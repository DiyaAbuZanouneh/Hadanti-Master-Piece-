<?php

namespace Tests\Feature\Bookings;

use App\Models\AgeGroup;
use App\Models\Classroom;
use App\Models\Notification;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\Support\Scenario;
use Tests\TestCase;

class OwnerBookingTest extends TestCase
{
    use RefreshDatabase, Scenario;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-10 10:00:00');
    }

    // A pending booking and the classroom the owner will put the child in
    private function pending(array $overrides = []): array
    {
        $nursery = $this->makeNursery();
        $room = $this->makeClassroom($nursery, 1);
        $booking = $this->makeBooking('pending', $overrides + ['nursery' => $nursery, 'classroom_id' => null]);

        return [$booking, $room, $nursery->owner];
    }

    public function test_accepting_gives_a_seat_and_tells_the_parent(): void
    {
        [$booking, $room, $owner] = $this->pending();
        Sanctum::actingAs($owner);

        $this->postJson("/api/owner/bookings/{$booking->id}/accept", ['classroom_id' => $room->id])->assertOk();

        $booking->refresh();
        $this->assertSame('accepted', $booking->status);
        $this->assertSame($room->id, $booking->classroom_id);
        $this->assertNotNull($booking->accepted_at);
        $this->assertTrue(Notification::where('user_id', $booking->parent_id)->where('type', 'booking_accepted')->exists());
    }

    public function test_an_owner_cannot_answer_another_nurserys_booking(): void
    {
        [$booking, $room] = $this->pending();
        Sanctum::actingAs($this->makeNursery()->owner);

        $this->postJson("/api/owner/bookings/{$booking->id}/accept", ['classroom_id' => $room->id])->assertNotFound();
        $this->postJson("/api/owner/bookings/{$booking->id}/reject", ['reason' => 'No'])->assertNotFound();

        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_a_classroom_of_another_nursery_is_refused(): void
    {
        [$booking, , $owner] = $this->pending();
        $foreign = $this->makeClassroom($this->makeNursery());
        Sanctum::actingAs($owner);

        $this->postJson("/api/owner/bookings/{$booking->id}/accept", ['classroom_id' => $foreign->id])->assertStatus(422);
    }

    public function test_a_full_classroom_refuses_the_accept(): void
    {
        [$booking, $room, $owner] = $this->pending(['start_date' => '2026-12-20']);
        $this->makeBooking('paid', ['nursery' => $booking->nursery, 'classroom_id' => $room->id, 'start_date' => '2026-12-20']);
        Sanctum::actingAs($owner);

        $this->postJson("/api/owner/bookings/{$booking->id}/accept", ['classroom_id' => $room->id])
            ->assertStatus(409)
            ->assertJsonPath('code', 'classroom_full');

        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_the_same_classroom_on_another_day_is_not_full(): void
    {
        [$booking, $room, $owner] = $this->pending(['start_date' => '2026-12-21']);
        $this->makeBooking('paid', ['nursery' => $booking->nursery, 'classroom_id' => $room->id, 'start_date' => '2026-12-20']);
        Sanctum::actingAs($owner);

        $this->postJson("/api/owner/bookings/{$booking->id}/accept", ['classroom_id' => $room->id])->assertOk();
    }

    public function test_a_classroom_for_another_age_is_refused(): void
    {
        [$booking, , $owner] = $this->pending();
        $babies = AgeGroup::create(['name' => 'Babies', 'min_months' => 0, 'max_months' => 12, 'is_active' => true]);
        $babyRoom = Classroom::create(['nursery_id' => $booking->nursery_id, 'name' => 'Babies', 'age_group_id' => $babies->id, 'capacity' => 5]);
        Sanctum::actingAs($owner);

        $this->postJson("/api/owner/bookings/{$booking->id}/accept", ['classroom_id' => $babyRoom->id])
            ->assertStatus(409)
            ->assertJsonPath('code', 'age_mismatch');
    }

    public function test_only_a_pending_booking_can_be_accepted_or_rejected(): void
    {
        [$booking, $room, $owner] = $this->pending();
        $booking->update(['status' => 'cancelled']);
        Sanctum::actingAs($owner);

        $this->postJson("/api/owner/bookings/{$booking->id}/accept", ['classroom_id' => $room->id])
            ->assertStatus(409)->assertJsonPath('code', 'not_pending');
        $this->postJson("/api/owner/bookings/{$booking->id}/reject", ['reason' => 'Late'])
            ->assertStatus(409)->assertJsonPath('code', 'not_pending');

        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_a_nursery_with_an_expired_license_cannot_accept(): void
    {
        [$booking, $room, $owner] = $this->pending();
        $booking->nursery->update(['license_expiry' => '2026-12-01']);
        Sanctum::actingAs($owner);

        $this->postJson("/api/owner/bookings/{$booking->id}/accept", ['classroom_id' => $room->id])
            ->assertStatus(409)
            ->assertJsonPath('code', 'nursery_inactive');
    }

    public function test_rejecting_needs_a_reason_and_tells_the_parent(): void
    {
        [$booking, , $owner] = $this->pending();
        Sanctum::actingAs($owner);

        $this->postJson("/api/owner/bookings/{$booking->id}/reject", [])->assertStatus(422);

        $this->postJson("/api/owner/bookings/{$booking->id}/reject", ['reason' => 'No place'])->assertOk();

        $booking->refresh();
        $this->assertSame('rejected', $booking->status);
        $this->assertSame('No place', $booking->reject_reason);
        $this->assertNull($booking->classroom_id);
        $this->assertTrue(Notification::where('user_id', $booking->parent_id)->where('type', 'booking_rejected')->exists());
    }

    public function test_moving_a_paid_child_to_another_classroom_keeps_the_payment(): void
    {
        $nursery = $this->makeNursery();
        $from = $this->makeClassroom($nursery);
        $to = $this->makeClassroom($nursery);
        $booking = $this->makeBooking('paid', ['nursery' => $nursery, 'classroom_id' => $from->id]);
        $this->makePaidPayment($booking);
        Sanctum::actingAs($nursery->owner);

        $this->postJson("/api/owner/bookings/{$booking->id}/move", ['classroom_id' => $to->id])->assertOk();

        $booking->refresh();
        $this->assertSame($to->id, $booking->classroom_id);
        $this->assertSame('paid', $booking->status);
        $this->assertSame(1, Payment::count());
        $this->assertTrue(Notification::where('user_id', $booking->parent_id)->where('type', 'booking_moved')->exists());
    }

    public function test_moving_to_the_same_or_a_full_classroom_is_refused(): void
    {
        $nursery = $this->makeNursery();
        $from = $this->makeClassroom($nursery);
        $small = $this->makeClassroom($nursery, 1);
        $booking = $this->makeBooking('accepted', ['nursery' => $nursery, 'classroom_id' => $from->id, 'start_date' => '2026-12-20']);
        $this->makeBooking('paid', ['nursery' => $nursery, 'classroom_id' => $small->id, 'start_date' => '2026-12-20']);
        Sanctum::actingAs($nursery->owner);

        $this->postJson("/api/owner/bookings/{$booking->id}/move", ['classroom_id' => $from->id])
            ->assertStatus(409)->assertJsonPath('code', 'same_classroom');
        $this->postJson("/api/owner/bookings/{$booking->id}/move", ['classroom_id' => $small->id])
            ->assertStatus(409)->assertJsonPath('code', 'classroom_full');
    }

    public function test_a_pending_or_ended_booking_cannot_be_moved(): void
    {
        $nursery = $this->makeNursery();
        $to = $this->makeClassroom($nursery);
        $pending = $this->makeBooking('pending', ['nursery' => $nursery]);
        $ended = $this->makeBooking('paid', ['nursery' => $nursery, 'start_date' => '2026-12-01']);
        Sanctum::actingAs($nursery->owner);

        $this->postJson("/api/owner/bookings/{$pending->id}/move", ['classroom_id' => $to->id])
            ->assertStatus(409)->assertJsonPath('code', 'not_movable');
        $this->postJson("/api/owner/bookings/{$ended->id}/move", ['classroom_id' => $to->id])
            ->assertStatus(409)->assertJsonPath('code', 'not_movable');
    }

    public function test_the_owner_cancels_a_paid_booking_with_a_reason_and_the_parent_is_refunded(): void
    {
        Http::fake([
            'https://api.stripe.com/v1/refunds' => Http::response(['id' => 're_owner', 'status' => 'succeeded']),
            'https://api.stripe.com/v1/checkout/sessions*' => Http::response([]),
        ]);
        $booking = $this->makeBooking('paid', ['start_date' => '2026-12-20']);
        $this->makePaidPayment($booking, 10);
        Sanctum::actingAs($booking->nursery->owner);

        $this->postJson("/api/owner/bookings/{$booking->id}/cancel", [])->assertStatus(422);

        $this->postJson("/api/owner/bookings/{$booking->id}/cancel", ['reason' => 'Closed'])
            ->assertOk()
            ->assertJsonPath('refund', 10);

        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame('Closed', $booking->fresh()->reject_reason);
    }

    public function test_the_owner_list_shows_only_their_nursery(): void
    {
        $mine = $this->makeBooking('pending');
        $this->makeBooking('pending');
        Sanctum::actingAs($mine->nursery->owner);

        $this->getJson('/api/owner/bookings')
            ->assertOk()
            ->assertJsonCount(1, 'bookings.data')
            ->assertJsonPath('bookings.data.0.id', $mine->id);
    }
}
