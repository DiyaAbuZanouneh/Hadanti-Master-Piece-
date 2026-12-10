<?php

namespace Tests\Feature\Admin;

use App\Models\AgeGroup;
use App\Models\CancellationPolicy;
use App\Models\Classroom;
use App\Models\CommissionSetting;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\Support\Scenario;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase, Scenario;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-10 10:00:00');
        Mail::fake();
        $this->admin = $this->makeUser('admin');
        Sanctum::actingAs($this->admin);
    }

    // ---- cancellation requests ----

    private function cancellationRequest($booking, array $overrides = []): Ticket
    {
        return Ticket::create($overrides + [
            'user_id' => $booking->parent_id, 'booking_id' => $booking->id, 'nursery_id' => $booking->nursery_id,
            'type' => 'inquiry', 'category' => 'cancellation', 'description' => 'Please cancel', 'status' => 'open',
        ]);
    }

    private function fakeStripeRefund(string $status = 'succeeded'): void
    {
        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions*' => Http::response([]),
            'https://api.stripe.com/v1/refunds' => Http::response(['id' => 're_admin', 'status' => $status]),
        ]);
    }

    public function test_approving_a_request_cancels_the_booking_and_refunds_by_the_policy(): void
    {
        $this->fakeStripeRefund();
        $this->setPolicy(7, 50);
        $booking = $this->makeBooking('paid', ['start_date' => '2026-12-13']);
        $this->makePaidPayment($booking, 10);
        $ticket = $this->cancellationRequest($booking, ['created_at' => now()]);

        $this->postJson("/api/admin/cancellation-requests/{$ticket->id}/approve", ['admin_note' => 'Agreed'])
            ->assertOk()
            ->assertJsonPath('refund.amount', 5)
            ->assertJsonPath('refund.percent', 50);

        $this->assertSame('cancelled', $booking->fresh()->status);
        $ticket->refresh();
        $this->assertSame('closed', $ticket->status);
        $this->assertSame($this->admin->id, $ticket->closed_by);

        $refund = Payment::where('type', 'refund')->first();
        $this->assertEquals(5, $refund->amount);
        $this->assertSame('refunded', $refund->status);
        $this->assertTrue(Notification::where('user_id', $booking->parent_id)->where('type', 'booking_refunded')->exists());
    }

    public function test_the_refund_uses_the_time_of_the_request_not_of_the_approval(): void
    {
        $this->fakeStripeRefund();
        $this->setPolicy(7, 50);
        $booking = $this->makeBooking('paid', ['start_date' => '2026-12-20']);
        $this->makePaidPayment($booking, 10);
        // Asked 15 days before the start, approved 10 days before it
        $ticket = $this->cancellationRequest($booking, ['created_at' => now()->subDays(5)]);
        $ticket->forceFill(['created_at' => '2026-12-05 10:00:00'])->save();

        $this->postJson("/api/admin/cancellation-requests/{$ticket->id}/approve")->assertOk()->assertJsonPath('refund.percent', 100);
    }

    public function test_a_request_is_answered_once_and_an_unpaid_booking_refunds_nothing(): void
    {
        $this->fakeStripeRefund();
        $booking = $this->makeBooking('accepted');
        $ticket = $this->cancellationRequest($booking);

        $this->postJson("/api/admin/cancellation-requests/{$ticket->id}/approve")->assertOk()->assertJsonPath('refund.amount', 0);
        $this->postJson("/api/admin/cancellation-requests/{$ticket->id}/approve")->assertStatus(409);
        $this->postJson("/api/admin/cancellation-requests/{$ticket->id}/reject", ['admin_note' => 'x'])->assertStatus(409);

        $this->assertSame(0, Payment::where('type', 'refund')->count());
    }

    public function test_a_stripe_outage_does_not_block_the_approval(): void
    {
        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions*' => Http::response([]),
            'https://api.stripe.com/v1/refunds' => Http::response([], 503),
        ]);
        $booking = $this->makeBooking('paid', ['start_date' => '2026-12-25']);
        $this->makePaidPayment($booking, 10);
        $ticket = $this->cancellationRequest($booking);

        $this->postJson("/api/admin/cancellation-requests/{$ticket->id}/approve")->assertOk();

        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame('pending', Payment::where('type', 'refund')->first()->status);
    }

    public function test_a_booking_already_finished_cannot_be_cancelled_by_approval(): void
    {
        $booking = $this->makeBooking('completed');
        $ticket = $this->cancellationRequest($booking);

        $this->postJson("/api/admin/cancellation-requests/{$ticket->id}/approve")->assertStatus(409);

        $this->assertSame('completed', $booking->fresh()->status);
        $this->assertSame('open', $ticket->fresh()->status);
    }

    public function test_rejecting_needs_a_note_and_keeps_the_booking(): void
    {
        $booking = $this->makeBooking('paid');
        $ticket = $this->cancellationRequest($booking);

        $this->postJson("/api/admin/cancellation-requests/{$ticket->id}/reject", [])->assertStatus(422);
        $this->postJson("/api/admin/cancellation-requests/{$ticket->id}/reject", ['admin_note' => 'Too late'])->assertOk();

        $this->assertSame('paid', $booking->fresh()->status);
        $this->assertSame('closed', $ticket->fresh()->status);
        $this->assertTrue(Notification::where('user_id', $booking->parent_id)->where('type', 'cancellation_rejected')->exists());
    }

    public function test_the_request_list_previews_the_refund_for_open_requests_only(): void
    {
        $this->setPolicy(7, 50);
        $booking = $this->makeBooking('paid', ['start_date' => '2026-12-20']);
        $this->makePaidPayment($booking, 10);
        $open = $this->cancellationRequest($booking, ['created_at' => now()]);
        $closed = $this->cancellationRequest($this->makeBooking('paid'), ['status' => 'closed']);

        $data = collect($this->getJson('/api/admin/cancellation-requests')->assertOk()->json('data'))->keyBy('id');

        $this->assertEquals(10, $data[$open->id]['refund_preview']['amount']);
        $this->assertNull($data[$closed->id]['refund_preview']);
    }

    public function test_the_admin_can_send_a_failed_refund_again(): void
    {
        $this->fakeStripeRefund();
        $booking = $this->makeBooking('cancelled');
        $original = $this->makePaidPayment($booking, 10);
        $refund = Payment::create([
            'booking_id' => $booking->id, 'refund_of_id' => $original->id, 'amount' => 10,
            'type' => 'refund', 'status' => 'failed',
        ]);

        $this->postJson("/api/admin/payments/{$refund->id}/retry-refund")->assertOk();
        $this->assertSame('refunded', $refund->fresh()->status);

        $this->postJson("/api/admin/payments/{$refund->id}/retry-refund")->assertStatus(409)->assertJsonPath('code', 'not_failed');
        $this->postJson("/api/admin/payments/{$original->id}/retry-refund")->assertStatus(409);
    }

    public function test_the_payment_totals_count_only_money_that_really_moved(): void
    {
        $booking = $this->makeBooking('paid');
        $this->makePaidPayment($booking, 10);
        Payment::create(['booking_id' => $booking->id, 'amount' => 3, 'type' => 'refund', 'status' => 'refunded']);
        Payment::create(['booking_id' => $booking->id, 'amount' => 2, 'type' => 'refund', 'status' => 'pending']);
        Payment::create(['booking_id' => $booking->id, 'amount' => 4, 'type' => 'payment', 'status' => 'pending', 'gateway_ref' => 'cs_wait']);

        $this->getJson('/api/admin/payments')
            ->assertOk()
            ->assertJsonPath('summary.received', 10)
            ->assertJsonPath('summary.refunded', 3)
            ->assertJsonPath('summary.net', 7)
            ->assertJsonPath('summary.pending', 4);
    }

    // ---- policy, commission, age groups ----

    public function test_the_policy_is_read_and_updated_within_limits(): void
    {
        $this->getJson('/api/admin/cancellation-policy')->assertOk()->assertJsonStructure(['full_refund_days', 'partial_refund_percent']);

        $this->putJson('/api/admin/cancellation-policy', ['full_refund_days' => 5, 'partial_refund_percent' => 30.5, 'description' => 'Terms'])->assertOk();

        $policy = CancellationPolicy::current();
        $this->assertSame(5, $policy->full_refund_days);
        $this->assertEquals(30.5, $policy->partial_refund_percent);

        $this->putJson('/api/admin/cancellation-policy', ['full_refund_days' => 400, 'partial_refund_percent' => 30])->assertStatus(422);
        $this->putJson('/api/admin/cancellation-policy', ['full_refund_days' => 5, 'partial_refund_percent' => 101])->assertStatus(422);
        $this->putJson('/api/admin/cancellation-policy', ['full_refund_days' => 5, 'partial_refund_percent' => 10.123])->assertStatus(422);
    }

    public function test_the_commission_and_the_payment_window_are_limited(): void
    {
        $this->putJson('/api/admin/commission-setting', ['default_rate' => 12.5, 'payment_timeout_hours' => 48])->assertOk();

        $setting = CommissionSetting::current();
        $this->assertEquals(12.5, $setting->default_rate);
        $this->assertSame(48, $setting->payment_timeout_hours);

        $this->putJson('/api/admin/commission-setting', ['default_rate' => 101, 'payment_timeout_hours' => 48])->assertStatus(422);
        $this->putJson('/api/admin/commission-setting', ['default_rate' => 10, 'payment_timeout_hours' => 1])->assertStatus(422);
        $this->putJson('/api/admin/commission-setting', ['default_rate' => 10, 'payment_timeout_hours' => 9999])->assertStatus(422);
    }

    public function test_the_commission_of_one_booking_changes_only_before_payment(): void
    {
        $pending = $this->makeBooking('pending');
        $paid = $this->makeBooking('paid');

        $this->patchJson("/api/admin/bookings/{$pending->id}/commission", ['commission_rate' => 7.5])->assertOk();
        $this->assertEquals(7.5, $pending->fresh()->commission_rate);

        $this->patchJson("/api/admin/bookings/{$paid->id}/commission", ['commission_rate' => 7.5])->assertStatus(409);
        $this->patchJson("/api/admin/bookings/{$pending->id}/commission", ['commission_rate' => 150])->assertStatus(422);
    }

    public function test_a_new_commission_rate_does_not_touch_existing_bookings(): void
    {
        $booking = $this->makeBooking('pending', ['commission_rate' => 10]);

        $this->putJson('/api/admin/commission-setting', ['default_rate' => 25, 'payment_timeout_hours' => 72])->assertOk();

        $this->assertEquals(10, $booking->fresh()->commission_rate);
    }

    public function test_age_groups_have_unique_names_and_a_sensible_range(): void
    {
        $this->postJson('/api/admin/age-groups', ['name' => 'Toddlers', 'min_months' => 12, 'max_months' => 36, 'is_active' => true])->assertCreated();

        $this->postJson('/api/admin/age-groups', ['name' => 'Toddlers', 'min_months' => 0, 'max_months' => 5, 'is_active' => true])->assertStatus(422);
        $this->postJson('/api/admin/age-groups', ['name' => 'Bad', 'min_months' => 20, 'max_months' => 10, 'is_active' => true])->assertStatus(422);
        $this->postJson('/api/admin/age-groups', ['name' => 'Same', 'min_months' => 20, 'max_months' => 20, 'is_active' => true])->assertStatus(422);

        $group = AgeGroup::where('name', 'Toddlers')->first();
        $this->putJson("/api/admin/age-groups/{$group->id}", ['name' => 'Toddlers', 'min_months' => 12, 'max_months' => 40, 'is_active' => false])->assertOk();
        $this->assertSame(40, $group->fresh()->max_months);
    }

    public function test_an_age_group_in_use_is_deactivated_not_deleted(): void
    {
        $group = AgeGroup::create(['name' => 'Used', 'min_months' => 0, 'max_months' => 24, 'is_active' => true]);
        $free = AgeGroup::create(['name' => 'Free', 'min_months' => 25, 'max_months' => 48, 'is_active' => true]);
        Classroom::create(['nursery_id' => $this->makeNursery()->id, 'name' => 'R', 'age_group_id' => $group->id, 'capacity' => 3]);

        $this->deleteJson("/api/admin/age-groups/{$group->id}")->assertStatus(409);
        $this->deleteJson("/api/admin/age-groups/{$free->id}")->assertOk();

        $this->assertNotNull(AgeGroup::find($group->id));
        $this->assertNull(AgeGroup::find($free->id));
    }

    // ---- users ----

    public function test_a_new_admin_is_created_only_with_the_current_admins_password(): void
    {
        $body = ['name' => 'Second Admin', 'email' => 'admin2@example.test'];

        $this->postJson('/api/admin/users', $body)->assertStatus(422);
        $this->postJson('/api/admin/users', $body + ['current_password' => 'wrong'])->assertStatus(422);
        $this->postJson('/api/admin/users', $body + ['current_password' => 'password'])->assertCreated();

        $new = User::where('email', 'admin2@example.test')->first();
        $this->assertSame('admin', $new->role);
        $this->assertNotNull($new->email_verified_at);
    }

    public function test_the_admin_cannot_suspend_themselves_but_suspends_others_and_closes_their_sessions(): void
    {
        $parent = $this->makeUser('parent');
        $parent->createToken('phone');

        $this->patchJson("/api/admin/users/{$this->admin->id}/status", ['status' => 'suspended'])->assertForbidden();
        $this->patchJson("/api/admin/users/{$parent->id}/status", ['status' => 'banned'])->assertStatus(422);

        $this->patchJson("/api/admin/users/{$parent->id}/status", ['status' => 'suspended'])->assertOk();

        $this->assertSame('suspended', $parent->fresh()->status);
        $this->assertSame(0, $parent->tokens()->count());

        $this->patchJson("/api/admin/users/{$parent->id}/status", ['status' => 'active'])->assertOk();
    }

    public function test_changing_an_admins_email_needs_a_password_and_never_your_own(): void
    {
        $other = $this->makeUser('admin');
        $parent = $this->makeUser('parent');

        $this->patchJson("/api/admin/users/{$other->id}", ['name' => 'N', 'email' => 'new@example.test'])->assertStatus(422);
        $this->patchJson("/api/admin/users/{$other->id}", ['name' => 'N', 'email' => 'new@example.test', 'current_password' => 'password'])->assertOk();

        $this->patchJson("/api/admin/users/{$this->admin->id}", ['name' => 'Me', 'email' => 'mine@example.test'])->assertForbidden();

        $this->patchJson("/api/admin/users/{$parent->id}", ['name' => 'Renamed', 'email' => $parent->email])->assertOk();
        $this->patchJson("/api/admin/users/{$parent->id}", ['name' => 'Renamed', 'email' => $other->fresh()->email])->assertStatus(422);
    }

    public function test_the_user_list_filters_by_role_status_and_search(): void
    {
        $this->makeUser('parent', ['name' => 'Layla Hassan']);
        $this->makeUser('parent', ['name' => 'Omar Said', 'status' => 'suspended']);
        $this->makeUser('owner', ['name' => 'Layla Owner']);

        $this->getJson('/api/admin/users?role=parent')->assertJsonCount(2, 'data');
        $this->getJson('/api/admin/users?status=suspended')->assertJsonCount(1, 'data');
        $this->getJson('/api/admin/users?search=Layla')->assertJsonCount(2, 'data');
        $this->getJson('/api/admin/users?role=teacher')->assertJsonCount(0, 'data');
        $this->getJson('/api/admin/users?role=nobody')->assertStatus(422);
    }

    // ---- tickets and reviews ----

    public function test_replying_to_a_ticket_mails_and_notifies_the_sender(): void
    {
        $parent = $this->makeUser('parent');
        $ticket = Ticket::create(['user_id' => $parent->id, 'type' => 'complaint', 'description' => 'Noisy', 'status' => 'open']);

        $this->patchJson("/api/admin/tickets/{$ticket->id}", ['status' => 'in_progress'])->assertStatus(422);
        $this->patchJson("/api/admin/tickets/{$ticket->id}", ['status' => 'closed', 'admin_note' => 'Handled'])->assertOk();

        $ticket->refresh();
        $this->assertSame('closed', $ticket->status);
        $this->assertSame($this->admin->id, $ticket->closed_by);
        $this->assertNotNull($ticket->closed_at);
        $this->assertTrue(Notification::where('user_id', $parent->id)->where('type', 'ticket_replied')->exists());

        $this->patchJson("/api/admin/tickets/{$ticket->id}", ['status' => 'open', 'admin_note' => 'Handled'])->assertOk();
        $this->assertNull($ticket->fresh()->closed_by);
    }

    public function test_a_cancellation_request_is_not_handled_as_a_normal_ticket(): void
    {
        $ticket = $this->cancellationRequest($this->makeBooking('paid'));

        $this->patchJson("/api/admin/tickets/{$ticket->id}", ['status' => 'closed', 'admin_note' => 'x'])->assertStatus(409);

        $this->assertSame('open', $ticket->fresh()->status);
    }

    public function test_a_teachers_ticket_is_answered_by_mail_without_an_app_notification(): void
    {
        $teacher = $this->makeTeacher($this->makeNursery());
        $ticket = Ticket::create(['user_id' => $teacher->id, 'type' => 'inquiry', 'description' => '?', 'status' => 'open']);

        $this->patchJson("/api/admin/tickets/{$ticket->id}", ['status' => 'closed', 'admin_note' => 'Answer'])->assertOk();

        $this->assertSame(0, Notification::where('user_id', $teacher->id)->count());
    }

    public function test_the_ticket_list_filters_by_the_role_of_the_sender(): void
    {
        $parent = $this->makeUser('parent');
        $owner = $this->makeNursery()->owner;
        Ticket::create(['user_id' => $parent->id, 'type' => 'complaint', 'description' => 'a', 'status' => 'open']);
        Ticket::create(['user_id' => $owner->id, 'type' => 'inquiry', 'description' => 'b', 'status' => 'open']);

        $this->getJson('/api/admin/tickets?role=owner')->assertJsonCount(1, 'data');
        $this->getJson('/api/admin/tickets?type=complaint')->assertJsonCount(1, 'data');
        $this->getJson('/api/admin/tickets')->assertJsonCount(2, 'data');
    }

    public function test_hiding_a_review_removes_it_from_the_owner_and_can_be_undone(): void
    {
        $booking = $this->makeBooking('completed');
        $review = Review::create([
            'booking_id' => $booking->id, 'parent_id' => $booking->parent_id, 'nursery_id' => $booking->nursery_id, 'stars' => 1, 'comment' => 'Rude',
        ]);

        $this->patchJson("/api/admin/reviews/{$review->id}/visibility", ['is_hidden' => 'maybe'])->assertStatus(422);
        $this->patchJson("/api/admin/reviews/{$review->id}/visibility", ['is_hidden' => true])->assertOk();

        Sanctum::actingAs($booking->nursery->owner);
        $this->getJson('/api/owner/reviews')->assertJsonCount(0, 'reviews.data');

        Sanctum::actingAs($this->admin);
        $this->patchJson("/api/admin/reviews/{$review->id}/visibility", ['is_hidden' => false])->assertOk();
        $this->getJson('/api/admin/reviews?hidden=0')->assertJsonCount(1, 'data');
        $this->getJson('/api/admin/reviews?hidden=1')->assertJsonCount(0, 'data');
    }

    // ---- reading pages ----

    public function test_the_overview_pages_load_with_data(): void
    {
        $booking = $this->makeBooking('paid');
        $this->makePaidPayment($booking, 10);

        foreach (['stats', 'profits', 'bookings', 'users', 'tickets', 'reviews', 'logs', 'notifications', 'payments', 'nurseries', 'age-groups'] as $page) {
            $this->getJson("/api/admin/{$page}")->assertOk();
        }

        $this->getJson("/api/admin/bookings/{$booking->id}")->assertOk()->assertJsonPath('id', $booking->id);
        $this->getJson('/api/admin/bookings?status=paid')->assertJsonPath('summary.paid', 1);
        $this->getJson('/api/admin/bookings?status=oops')->assertStatus(422);
    }
}
