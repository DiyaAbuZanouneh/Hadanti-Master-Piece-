<?php

namespace Tests\Feature\Bookings;

use App\Models\AgeGroup;
use App\Models\Booking;
use App\Models\Classroom;
use App\Models\CommissionSetting;
use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\Scenario;
use Tests\TestCase;

class ParentBookingTest extends TestCase
{
    use RefreshDatabase, Scenario;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-10 10:00:00');
    }

    // A nursery that can be booked, a parent and the parent's child
    private function world(): array
    {
        $nursery = $this->makeNursery();
        $this->makeClassroom($nursery);
        $parent = $this->makeUser('parent');
        $child = $this->makeChild($parent);

        return [$parent, $child, $nursery];
    }

    private function book($parent, $child, $nursery, array $extra = [])
    {
        Sanctum::actingAs($parent);

        return $this->postJson('/api/parent/bookings', $extra + [
            'child_id'   => $child->id,
            'nursery_id' => $nursery->id,
            'date'       => '2026-12-20',
        ]);
    }

    public function test_a_daily_booking_starts_pending_with_the_price_and_commission_copied(): void
    {
        CommissionSetting::current()->update(['default_rate' => 12.5]);
        [$parent, $child, $nursery] = $this->world();

        $this->book($parent, $child, $nursery)->assertCreated();

        $booking = Booking::first();
        $this->assertSame('pending', $booking->status);
        $this->assertSame('daily', $booking->type);
        $this->assertEquals(10, $booking->price);
        $this->assertEquals(12.5, $booking->commission_rate);
        $this->assertSame('2026-12-20', $booking->start_date->toDateString());
        $this->assertSame('2026-12-20', $booking->end_date->toDateString());
    }

    public function test_a_monthly_booking_needs_days_and_lasts_one_month(): void
    {
        [$parent, $child, $nursery] = $this->world();

        $this->book($parent, $child, $nursery, ['type' => 'monthly'])->assertStatus(422);

        $this->book($parent, $child, $nursery, ['type' => 'monthly', 'days' => ['mon', 'tue']])->assertCreated();

        $booking = Booking::first();
        $this->assertSame('2027-01-19', $booking->end_date->toDateString());
        $this->assertSame('mon,tue', $booking->days_of_week);
        $this->assertEquals(100, $booking->price);
    }

    public function test_a_past_date_is_refused(): void
    {
        [$parent, $child, $nursery] = $this->world();

        $this->book($parent, $child, $nursery, ['date' => '2026-12-01'])->assertStatus(422);
        $this->assertSame(0, Booking::count());
    }

    public function test_a_parent_cannot_book_with_another_parents_child(): void
    {
        [, , $nursery] = $this->world();
        $stranger = $this->makeUser('parent');
        $othersChild = $this->makeChild($this->makeUser('parent'));

        $this->book($stranger, $othersChild, $nursery)->assertNotFound();
    }

    public function test_a_nursery_that_cannot_be_booked_is_refused(): void
    {
        [$parent, $child, $nursery] = $this->world();
        $nursery->update(['status' => 'suspended']);

        $this->book($parent, $child, $nursery)->assertStatus(409)->assertJsonPath('code', 'nursery_unavailable');
    }

    public function test_a_nursery_whose_license_ends_before_the_booking_is_refused(): void
    {
        [$parent, $child, $nursery] = $this->world();
        $nursery->update(['license_expiry' => '2026-12-15']);

        $this->book($parent, $child, $nursery)->assertStatus(409)->assertJsonPath('code', 'nursery_unavailable');
    }

    public function test_a_nursery_without_a_price_for_that_type_is_refused(): void
    {
        [$parent, $child, $nursery] = $this->world();
        $nursery->update(['daily_price' => null]);

        $this->book($parent, $child, $nursery)->assertStatus(409)->assertJsonPath('code', 'nursery_unavailable');
    }

    public function test_a_child_outside_every_age_group_is_refused(): void
    {
        $nursery = $this->makeNursery();
        $babies = AgeGroup::create(['name' => 'Babies', 'min_months' => 0, 'max_months' => 12, 'is_active' => true]);
        Classroom::create(['nursery_id' => $nursery->id, 'name' => 'Babies room', 'age_group_id' => $babies->id, 'capacity' => 5]);
        $parent = $this->makeUser('parent');
        $child = $this->makeChild($parent);

        $this->book($parent, $child, $nursery)->assertStatus(409)->assertJsonPath('code', 'age_mismatch');
    }

    public function test_the_same_child_cannot_be_booked_twice_for_the_same_day(): void
    {
        [$parent, $child, $nursery] = $this->world();

        $this->book($parent, $child, $nursery)->assertCreated();
        $this->book($parent, $child, $nursery)->assertStatus(409)->assertJsonPath('code', 'already_booked');

        $this->assertSame(1, Booking::count());
    }

    public function test_a_parent_sees_only_their_own_bookings(): void
    {
        $mine = $this->makeBooking('pending');
        $this->makeBooking('pending');

        Sanctum::actingAs($mine->parent);

        $this->getJson('/api/parent/bookings')
            ->assertOk()
            ->assertJsonCount(1, 'bookings')
            ->assertJsonPath('bookings.0.id', $mine->id);
    }

    public function test_the_paid_booking_shows_what_cancelling_today_returns(): void
    {
        $this->setPolicy(7, 50);
        $booking = $this->makeBooking('paid', ['start_date' => '2026-12-13']);
        $this->makePaidPayment($booking, 10);

        Sanctum::actingAs($booking->parent);

        $this->getJson('/api/parent/bookings')
            ->assertOk()
            ->assertJsonPath('bookings.0.refund_estimate.amount', 5)
            ->assertJsonMissing(['payments']);
    }

    public function test_a_parent_cancels_a_pending_booking_alone(): void
    {
        $booking = $this->makeBooking('pending');
        Sanctum::actingAs($booking->parent);

        $this->postJson("/api/parent/bookings/{$booking->id}/cancel")->assertOk();

        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_cancelling_an_accepted_booking_tells_the_nursery(): void
    {
        $booking = $this->makeBooking('accepted');
        Sanctum::actingAs($booking->parent);

        $this->postJson("/api/parent/bookings/{$booking->id}/cancel")->assertOk();

        $this->assertTrue(Notification::where('user_id', $booking->nursery->owner_id)->where('type', 'booking_cancelled')->exists());
    }

    public function test_a_paid_booking_cannot_be_cancelled_directly(): void
    {
        $booking = $this->makeBooking('paid');
        Sanctum::actingAs($booking->parent);

        $this->postJson("/api/parent/bookings/{$booking->id}/cancel")
            ->assertStatus(409)
            ->assertJsonPath('code', 'not_cancellable');

        $this->assertSame('paid', $booking->fresh()->status);
    }

    public function test_a_parent_cannot_cancel_another_parents_booking(): void
    {
        $booking = $this->makeBooking('pending');
        Sanctum::actingAs($this->makeUser('parent'));

        $this->postJson("/api/parent/bookings/{$booking->id}/cancel")->assertNotFound();

        $this->assertSame('pending', $booking->fresh()->status);
    }
}
