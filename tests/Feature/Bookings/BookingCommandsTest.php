<?php

namespace Tests\Feature\Bookings;

use App\Models\Booking;
use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\Scenario;
use Tests\TestCase;

class BookingCommandsTest extends TestCase
{
    use RefreshDatabase, Scenario;

    protected function setUp(): void
    {
        parent::setUp();

        // 13:00 in Amman, on 10 December
        Carbon::setTestNow('2026-12-10 10:00:00');
    }

    public function test_an_accepted_booking_not_paid_in_time_expires_and_both_sides_are_told(): void
    {
        $booking = $this->makeBooking('accepted', ['accepted_at' => now()->subHours(100)]);

        $this->artisan('bookings:expire')->assertSuccessful();

        $this->assertSame('expired', $booking->fresh()->status);
        $this->assertTrue(Notification::where('user_id', $booking->parent_id)->where('type', 'booking_expired')->exists());
        $this->assertTrue(Notification::where('user_id', $booking->nursery->owner_id)->where('type', 'booking_expired')->exists());
    }

    public function test_an_accepted_booking_still_inside_the_time_is_left_alone(): void
    {
        $booking = $this->makeBooking('accepted', ['accepted_at' => now()->subHours(10)]);

        $this->artisan('bookings:expire')->assertSuccessful();

        $this->assertSame('accepted', $booking->fresh()->status);
    }

    public function test_a_booking_expires_when_its_first_day_has_passed_even_inside_the_time(): void
    {
        $booking = $this->makeBooking('accepted', ['accepted_at' => now()->subHours(1), 'start_date' => '2026-12-09']);

        $this->artisan('bookings:expire')->assertSuccessful();

        $this->assertSame('expired', $booking->fresh()->status);
    }

    public function test_paid_and_pending_bookings_are_never_expired(): void
    {
        $paid = $this->makeBooking('paid', ['accepted_at' => now()->subHours(200)]);
        $pending = $this->makeBooking('pending', ['accepted_at' => now()->subHours(200)]);

        $this->artisan('bookings:expire')->assertSuccessful();

        $this->assertSame('paid', $paid->fresh()->status);
        $this->assertSame('pending', $pending->fresh()->status);
    }

    public function test_a_booking_paid_at_the_last_moment_is_paid_not_expired(): void
    {
        Http::fake(['https://api.stripe.com/v1/checkout/sessions/*' => Http::response([
            'id' => 'cs_test_pending', 'payment_status' => 'paid', 'payment_intent' => 'pi_x', 'amount_total' => 1410,
        ])]);
        $booking = $this->makeBooking('accepted', ['accepted_at' => now()->subHours(100)]);
        $payment = $this->makePendingPayment($booking);

        $this->artisan('bookings:expire')->assertSuccessful();

        $this->assertSame('paid', $booking->fresh()->status);
        $this->assertSame('paid', $payment->fresh()->status);
    }

    public function test_when_stripe_cannot_be_asked_the_booking_waits_and_the_command_fails(): void
    {
        Http::fake(['https://api.stripe.com/v1/checkout/sessions/*' => Http::response([], 500)]);
        $booking = $this->makeBooking('accepted', ['accepted_at' => now()->subHours(100)]);
        $this->makePendingPayment($booking);

        $this->artisan('bookings:expire')->assertFailed();

        $this->assertSame('accepted', $booking->fresh()->status);
    }

    public function test_an_unpaid_renewal_suspends_the_subscription(): void
    {
        $first = $this->makeBooking('paid', ['type' => 'monthly', 'start_date' => '2026-11-01']);
        $renewal = $this->makeBooking('accepted', [
            'type' => 'monthly', 'start_date' => '2026-12-01', 'nursery' => $first->nursery,
            'renewed_from_id' => $first->id, 'accepted_at' => now()->subHours(100),
        ]);

        $this->artisan('bookings:expire')->assertSuccessful();

        $this->assertSame('expired', $renewal->fresh()->status);
        $this->assertTrue(Notification::where('user_id', $renewal->parent_id)->where('type', 'subscription_suspended')->exists());
    }

    public function test_finished_paid_bookings_become_completed(): void
    {
        $ended = $this->makeBooking('paid', ['start_date' => '2026-12-09']);
        $today = $this->makeBooking('paid', ['start_date' => '2026-12-10']);
        $future = $this->makeBooking('paid', ['start_date' => '2026-12-20']);
        $accepted = $this->makeBooking('accepted', ['start_date' => '2026-12-01']);

        $this->artisan('bookings:complete')->assertSuccessful();

        $this->assertSame('completed', $ended->fresh()->status);
        $this->assertSame('paid', $today->fresh()->status);
        $this->assertSame('paid', $future->fresh()->status);
        $this->assertSame('accepted', $accepted->fresh()->status);
    }

    public function test_a_subscription_about_to_end_gets_next_month_waiting_for_payment(): void
    {
        // Ends on 12 December
        $current = $this->makeBooking('paid', ['type' => 'monthly', 'start_date' => '2026-11-13', 'days_of_week' => 'mon,tue']);
        $this->makePaidPayment($current, 100);

        $this->artisan('bookings:renew')->assertSuccessful();

        $next = Booking::where('renewed_from_id', $current->id)->first();
        $this->assertNotNull($next);
        $this->assertSame('accepted', $next->status);
        $this->assertSame('2026-12-13', $next->start_date->toDateString());
        $this->assertSame('2027-01-12', $next->end_date->toDateString());
        $this->assertSame('mon,tue', $next->days_of_week);
        $this->assertSame($current->classroom_id, $next->classroom_id);
        $this->assertEquals(100, $next->price);
        $this->assertTrue(Notification::where('user_id', $current->parent_id)->where('type', 'booking_renewed')->exists());
    }

    public function test_running_the_renewal_twice_creates_one_renewal(): void
    {
        $current = $this->makeBooking('paid', ['type' => 'monthly', 'start_date' => '2026-11-13']);

        $this->artisan('bookings:renew')->assertSuccessful();
        $this->artisan('bookings:renew')->assertSuccessful();

        $this->assertSame(1, Booking::where('renewed_from_id', $current->id)->count());
    }

    public function test_only_paid_monthly_subscriptions_ending_soon_are_renewed(): void
    {
        $this->makeBooking('paid', ['type' => 'monthly', 'start_date' => '2026-11-20']);
        $this->makeBooking('paid', ['type' => 'daily', 'start_date' => '2026-12-11']);
        $this->makeBooking('accepted', ['type' => 'monthly', 'start_date' => '2026-11-13']);
        $this->makeBooking('cancelled', ['type' => 'monthly', 'start_date' => '2026-11-13']);

        $this->artisan('bookings:renew')->assertSuccessful();

        $this->assertSame(0, Booking::whereNotNull('renewed_from_id')->count());
    }

    public function test_a_renewal_that_does_not_fit_tells_the_parent_once(): void
    {
        $nursery = $this->makeNursery();
        $room = $this->makeClassroom($nursery, 1);
        $current = $this->makeBooking('paid', [
            'type' => 'monthly', 'start_date' => '2026-11-13', 'nursery' => $nursery, 'classroom_id' => $room->id,
        ]);
        // Someone else already holds the only seat next month
        $this->makeBooking('paid', [
            'type' => 'monthly', 'start_date' => '2026-12-13', 'nursery' => $nursery, 'classroom_id' => $room->id,
        ]);

        $this->artisan('bookings:renew')->assertSuccessful();
        $this->artisan('bookings:renew')->assertSuccessful();

        $this->assertSame(0, Booking::where('renewed_from_id', $current->id)->count());
        $this->assertSame(1, Notification::where('user_id', $current->parent_id)->where('type', 'renewal_failed')->count());
    }
}
