<?php

namespace Tests\Feature\Content;

use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\Scenario;
use Tests\TestCase;

class TicketsTest extends TestCase
{
    use RefreshDatabase, Scenario;

    public function test_a_parent_sends_a_complaint(): void
    {
        $parent = $this->makeUser('parent');
        Sanctum::actingAs($parent);

        $this->postJson('/api/parent/tickets', ['kind' => 'complaint', 'description' => 'Too noisy'])->assertCreated();

        $ticket = Ticket::first();
        $this->assertSame($parent->id, $ticket->user_id);
        $this->assertSame('complaint', $ticket->type);
        $this->assertNull($ticket->category);
        $this->assertSame('open', $ticket->status);
    }

    public function test_the_ticket_form_is_checked(): void
    {
        Sanctum::actingAs($this->makeUser('parent'));

        $this->postJson('/api/parent/tickets', ['kind' => 'complaint'])->assertStatus(422);
        $this->postJson('/api/parent/tickets', ['kind' => 'other', 'description' => 'x'])->assertStatus(422);
        $this->postJson('/api/parent/tickets', ['kind' => 'cancellation', 'description' => 'x'])->assertStatus(422);
        $this->postJson('/api/parent/tickets', ['kind' => 'complaint', 'description' => str_repeat('a', 2001)])->assertStatus(422);
    }

    public function test_a_cancellation_request_is_linked_to_the_booking_and_its_nursery(): void
    {
        $booking = $this->makeBooking('paid');
        Sanctum::actingAs($booking->parent);

        $this->postJson('/api/parent/tickets', [
            'kind' => 'cancellation', 'booking_id' => $booking->id, 'description' => 'Moving away',
        ])->assertCreated();

        $ticket = Ticket::first();
        $this->assertSame('cancellation', $ticket->category);
        $this->assertSame($booking->id, $ticket->booking_id);
        $this->assertSame($booking->nursery_id, $ticket->nursery_id);
    }

    public function test_a_second_open_cancellation_request_for_the_same_booking_is_refused(): void
    {
        $booking = $this->makeBooking('paid');
        Sanctum::actingAs($booking->parent);
        $body = ['kind' => 'cancellation', 'booking_id' => $booking->id, 'description' => 'Moving away'];

        $this->postJson('/api/parent/tickets', $body)->assertCreated();
        $this->postJson('/api/parent/tickets', $body)->assertStatus(409)->assertJsonPath('code', 'already_requested');

        $this->assertSame(1, Ticket::count());
    }

    public function test_a_closed_request_allows_a_new_one(): void
    {
        $booking = $this->makeBooking('paid');
        Sanctum::actingAs($booking->parent);
        $body = ['kind' => 'cancellation', 'booking_id' => $booking->id, 'description' => 'Again'];

        $this->postJson('/api/parent/tickets', $body)->assertCreated();
        Ticket::first()->update(['status' => 'closed']);

        $this->postJson('/api/parent/tickets', $body)->assertCreated();
    }

    public function test_a_finished_booking_cannot_be_cancelled_by_request(): void
    {
        foreach (['cancelled', 'completed', 'rejected'] as $status) {
            $booking = $this->makeBooking($status);
            Sanctum::actingAs($booking->parent);

            $this->postJson('/api/parent/tickets', [
                'kind' => 'cancellation', 'booking_id' => $booking->id, 'description' => 'x',
            ])->assertStatus(409)->assertJsonPath('code', 'not_cancellable');
        }
    }

    public function test_a_parent_cannot_ask_to_cancel_another_parents_booking(): void
    {
        $booking = $this->makeBooking('paid');
        Sanctum::actingAs($this->makeUser('parent'));

        $this->postJson('/api/parent/tickets', [
            'kind' => 'cancellation', 'booking_id' => $booking->id, 'description' => 'x',
        ])->assertNotFound();
    }

    public function test_a_parent_sees_only_their_tickets(): void
    {
        $parent = $this->makeUser('parent');
        Ticket::create(['user_id' => $parent->id, 'type' => 'complaint', 'description' => 'Mine', 'status' => 'open']);
        Ticket::create(['user_id' => $this->makeUser('parent')->id, 'type' => 'complaint', 'description' => 'Theirs', 'status' => 'open']);
        Sanctum::actingAs($parent);

        $this->getJson('/api/parent/tickets')->assertOk()->assertJsonCount(1, 'tickets');
    }

    public function test_an_unanswered_ticket_can_be_withdrawn_once(): void
    {
        $parent = $this->makeUser('parent');
        $ticket = Ticket::create(['user_id' => $parent->id, 'type' => 'complaint', 'description' => 'x', 'status' => 'open']);
        Sanctum::actingAs($parent);

        $this->postJson("/api/parent/tickets/{$ticket->id}/withdraw")->assertOk();

        $ticket->refresh();
        $this->assertSame('closed', $ticket->status);
        $this->assertSame($parent->id, $ticket->closed_by);

        $this->postJson("/api/parent/tickets/{$ticket->id}/withdraw")->assertStatus(409)->assertJsonPath('code', 'not_withdrawable');
    }

    public function test_a_ticket_the_admin_answered_cannot_be_withdrawn(): void
    {
        $parent = $this->makeUser('parent');
        $ticket = Ticket::create(['user_id' => $parent->id, 'type' => 'complaint', 'description' => 'x', 'status' => 'open', 'admin_note' => 'We are on it']);
        Sanctum::actingAs($parent);

        $this->postJson("/api/parent/tickets/{$ticket->id}/withdraw")->assertStatus(409);
        $this->assertSame('open', $ticket->fresh()->status);
    }

    public function test_a_parent_cannot_withdraw_another_parents_ticket(): void
    {
        $ticket = Ticket::create(['user_id' => $this->makeUser('parent')->id, 'type' => 'complaint', 'description' => 'x', 'status' => 'open']);
        Sanctum::actingAs($this->makeUser('parent'));

        $this->postJson("/api/parent/tickets/{$ticket->id}/withdraw")->assertNotFound();
        $this->assertSame('open', $ticket->fresh()->status);
    }

    public function test_an_owner_and_a_teacher_write_to_the_admin_with_their_nursery_attached(): void
    {
        $nursery = $this->makeNursery();
        $teacher = $this->makeTeacher($nursery);

        Sanctum::actingAs($nursery->owner);
        $this->postJson('/api/owner/tickets', ['type' => 'inquiry', 'description' => 'Question'])->assertCreated();

        Sanctum::actingAs($teacher);
        $this->postJson('/api/teacher/tickets', ['type' => 'suggestion', 'description' => 'Idea'])->assertCreated();

        $this->assertSame(2, Ticket::where('nursery_id', $nursery->id)->count());
        $this->assertSame(1, Ticket::where('user_id', $nursery->owner_id)->count());
    }

    public function test_the_support_form_accepts_only_known_types(): void
    {
        Sanctum::actingAs($this->makeNursery()->owner);

        $this->postJson('/api/owner/tickets', ['type' => 'bug', 'description' => 'x'])->assertStatus(422);
        $this->postJson('/api/owner/tickets', ['type' => 'complaint'])->assertStatus(422);
    }

    public function test_support_tickets_are_private_and_withdrawable_by_the_sender_only(): void
    {
        $nursery = $this->makeNursery();
        $ticket = Ticket::create(['user_id' => $nursery->owner_id, 'type' => 'inquiry', 'description' => 'x', 'status' => 'open']);

        Sanctum::actingAs($this->makeNursery()->owner);
        $this->getJson('/api/owner/tickets')->assertJsonCount(0, 'tickets');
        $this->postJson("/api/owner/tickets/{$ticket->id}/withdraw")->assertNotFound();

        Sanctum::actingAs($nursery->owner);
        $this->postJson("/api/owner/tickets/{$ticket->id}/withdraw")->assertOk();
    }
}
