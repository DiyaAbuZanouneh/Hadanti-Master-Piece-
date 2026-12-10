<?php

namespace Tests\Feature\Content;

use App\Models\Review;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\Scenario;
use Tests\TestCase;

class ReviewsTest extends TestCase
{
    use RefreshDatabase, Scenario;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-10 10:00:00');
    }

    private function review($booking, array $overrides = []): Review
    {
        return Review::create($overrides + [
            'booking_id' => $booking->id, 'parent_id' => $booking->parent_id,
            'nursery_id' => $booking->nursery_id, 'stars' => 4, 'comment' => 'Good',
        ]);
    }

    public function test_a_completed_booking_is_reviewed_once(): void
    {
        $booking = $this->makeBooking('completed');
        Sanctum::actingAs($booking->parent);

        $this->postJson("/api/parent/bookings/{$booking->id}/review", ['stars' => 5, 'comment' => 'Lovely'])->assertCreated();
        $this->postJson("/api/parent/bookings/{$booking->id}/review", ['stars' => 1])
            ->assertStatus(409)->assertJsonPath('code', 'already_reviewed');

        $review = Review::first();
        $this->assertSame(5, $review->stars);
        $this->assertSame($booking->nursery_id, $review->nursery_id);
        $this->assertSame($booking->parent_id, $review->parent_id);
    }

    public function test_only_a_completed_booking_can_be_reviewed(): void
    {
        foreach (['pending', 'accepted', 'paid', 'cancelled'] as $status) {
            $booking = $this->makeBooking($status);
            Sanctum::actingAs($booking->parent);

            $this->postJson("/api/parent/bookings/{$booking->id}/review", ['stars' => 5])
                ->assertStatus(409)->assertJsonPath('code', 'not_completed');
        }

        $this->assertSame(0, Review::count());
    }

    public function test_the_stars_must_be_between_one_and_five(): void
    {
        $booking = $this->makeBooking('completed');
        Sanctum::actingAs($booking->parent);

        foreach ([0, 6, 'x', null] as $stars) {
            $this->postJson("/api/parent/bookings/{$booking->id}/review", ['stars' => $stars])->assertStatus(422);
        }
    }

    public function test_editing_marks_the_review_only_when_something_changed(): void
    {
        $booking = $this->makeBooking('completed');
        $review = $this->review($booking);
        Sanctum::actingAs($booking->parent);

        $this->putJson("/api/parent/reviews/{$review->id}", ['stars' => 4, 'comment' => 'Good'])->assertOk();
        $this->assertNull($review->fresh()->edited_at);

        $this->putJson("/api/parent/reviews/{$review->id}", ['stars' => 2, 'comment' => 'Changed my mind'])->assertOk();
        $review->refresh();
        $this->assertSame(2, $review->stars);
        $this->assertNotNull($review->edited_at);
    }

    public function test_editing_keeps_the_owners_reply(): void
    {
        $booking = $this->makeBooking('completed');
        $review = $this->review($booking, ['reply' => 'Thank you', 'replied_at' => now()]);
        Sanctum::actingAs($booking->parent);

        $this->putJson("/api/parent/reviews/{$review->id}", ['stars' => 3])->assertOk();

        $this->assertSame('Thank you', $review->fresh()->reply);
    }

    public function test_a_review_the_admin_hid_cannot_be_edited_but_can_be_deleted(): void
    {
        $booking = $this->makeBooking('completed');
        $review = $this->review($booking, ['is_hidden' => true]);
        Sanctum::actingAs($booking->parent);

        $this->putJson("/api/parent/reviews/{$review->id}", ['stars' => 5])
            ->assertStatus(409)->assertJsonPath('code', 'review_hidden');

        $this->deleteJson("/api/parent/reviews/{$review->id}")->assertOk();
        $this->assertNull(Review::find($review->id));
    }

    public function test_after_deleting_the_booking_can_be_reviewed_again(): void
    {
        $booking = $this->makeBooking('completed');
        $review = $this->review($booking);
        Sanctum::actingAs($booking->parent);

        $this->deleteJson("/api/parent/reviews/{$review->id}")->assertOk();
        $this->postJson("/api/parent/bookings/{$booking->id}/review", ['stars' => 5])->assertCreated();
    }

    public function test_a_parent_cannot_edit_or_delete_another_parents_review(): void
    {
        $booking = $this->makeBooking('completed');
        $review = $this->review($booking);
        Sanctum::actingAs($this->makeUser('parent'));

        $this->putJson("/api/parent/reviews/{$review->id}", ['stars' => 1])->assertNotFound();
        $this->deleteJson("/api/parent/reviews/{$review->id}")->assertNotFound();

        $this->assertSame(4, $review->fresh()->stars);
    }

    public function test_the_owner_replies_once_to_a_visible_review_of_their_nursery(): void
    {
        $booking = $this->makeBooking('completed');
        $review = $this->review($booking);
        Sanctum::actingAs($booking->nursery->owner);

        $this->postJson("/api/owner/reviews/{$review->id}/reply", [])->assertStatus(422);
        $this->postJson("/api/owner/reviews/{$review->id}/reply", ['reply' => 'Thanks!'])->assertOk();
        $this->postJson("/api/owner/reviews/{$review->id}/reply", ['reply' => 'Again'])->assertStatus(409);

        $review->refresh();
        $this->assertSame('Thanks!', $review->reply);
        $this->assertNotNull($review->replied_at);
    }

    public function test_an_owner_cannot_reply_to_another_nurserys_or_a_hidden_review(): void
    {
        $booking = $this->makeBooking('completed');
        $review = $this->review($booking);
        $hidden = $this->review($this->makeBooking('completed', ['nursery' => $booking->nursery]), ['is_hidden' => true]);

        Sanctum::actingAs($this->makeNursery()->owner);
        $this->postJson("/api/owner/reviews/{$review->id}/reply", ['reply' => 'x'])->assertNotFound();

        Sanctum::actingAs($booking->nursery->owner);
        $this->postJson("/api/owner/reviews/{$hidden->id}/reply", ['reply' => 'x'])->assertNotFound();
    }

    public function test_the_owner_list_hides_hidden_reviews_and_averages_the_visible_ones(): void
    {
        $nursery = $this->makeNursery();
        $this->review($this->makeBooking('completed', ['nursery' => $nursery]), ['stars' => 5]);
        $this->review($this->makeBooking('completed', ['nursery' => $nursery]), ['stars' => 3]);
        $this->review($this->makeBooking('completed', ['nursery' => $nursery]), ['stars' => 1, 'is_hidden' => true]);
        Sanctum::actingAs($nursery->owner);

        $this->getJson('/api/owner/reviews')
            ->assertOk()
            ->assertJsonPath('average', 4)
            ->assertJsonCount(2, 'reviews.data');
    }
}
