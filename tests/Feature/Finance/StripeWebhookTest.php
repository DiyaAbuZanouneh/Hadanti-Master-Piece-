<?php

namespace Tests\Feature\Finance;

use App\Models\Notification;
use App\Models\Payment;
use App\Services\StripeCheckout;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\Scenario;
use Tests\TestCase;

class StripeWebhookTest extends TestCase
{
    use RefreshDatabase, Scenario;

    private const SESSION_URL = 'https://api.stripe.com/v1/checkout/sessions/*';
    private const REFUNDS_URL = 'https://api.stripe.com/v1/refunds';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-10 10:00:00');
    }

    // Sends an event the way Stripe does, signed with the endpoint secret
    private function deliver(string $type, array $object, ?string $id = null, ?string $secret = null, ?int $time = null)
    {
        $body = json_encode(['id' => $id ?? 'evt_' . uniqid(), 'type' => $type, 'data' => ['object' => $object]]);
        $time ??= time();
        $signature = hash_hmac('sha256', $time . '.' . $body, $secret ?? config('services.stripe.webhook_secret'));

        return $this->call('POST', '/api/stripe/webhook', [], [], [], [
            'CONTENT_TYPE'          => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$time},v1={$signature}",
        ], $body);
    }

    private function paidSession(string $id = 'cs_test_pending'): array
    {
        return ['id' => $id, 'payment_status' => 'paid', 'payment_intent' => 'pi_web', 'amount_total' => 1410];
    }

    public function test_a_wrong_signature_is_refused(): void
    {
        $this->deliver('checkout.session.completed', ['id' => 'cs_x'], null, 'whsec_wrong')->assertStatus(400);

        $this->assertSame(0, DB::table('stripe_events')->count());
    }

    public function test_a_missing_signature_is_refused(): void
    {
        $this->postJson('/api/stripe/webhook', ['id' => 'evt_1', 'type' => 'x'])->assertStatus(400);
    }

    public function test_an_old_signed_request_is_refused(): void
    {
        $this->deliver('checkout.session.completed', ['id' => 'cs_x'], null, null, time() - 3600)->assertStatus(400);
    }

    public function test_an_event_we_do_not_use_is_accepted_and_ignored(): void
    {
        $this->deliver('customer.created', ['id' => 'cus_1'], 'evt_ignored')->assertOk();

        $this->assertTrue(DB::table('stripe_events')->where('event_id', 'evt_ignored')->exists());
    }

    public function test_a_completed_checkout_marks_the_payment_and_the_booking_paid(): void
    {
        Http::fake([self::SESSION_URL => Http::response($this->paidSession())]);
        $booking = $this->makeBooking('accepted');
        $payment = $this->makePendingPayment($booking);

        $this->deliver('checkout.session.completed', ['id' => 'cs_test_pending'])->assertOk();

        $payment->refresh();
        $this->assertSame('paid', $payment->status);
        $this->assertSame('pi_web', $payment->gateway_data['payment_intent']);
        $this->assertSame(1410, $payment->gateway_data['amount_cents']);
        $this->assertSame('paid', $booking->fresh()->status);
        $this->assertTrue(Notification::where('user_id', $booking->parent_id)->where('type', 'payment_received')->exists());
        $this->assertSame(0, Payment::where('type', 'refund')->count());
    }

    public function test_the_same_event_delivered_twice_is_handled_once(): void
    {
        Http::fake([self::SESSION_URL => Http::response($this->paidSession())]);
        $booking = $this->makeBooking('accepted');
        $this->makePendingPayment($booking);

        $this->deliver('checkout.session.completed', ['id' => 'cs_test_pending'], 'evt_same')->assertOk();
        $this->deliver('checkout.session.completed', ['id' => 'cs_test_pending'], 'evt_same')->assertOk();

        Http::assertSentCount(1);
        $this->assertSame(1, Notification::where('type', 'payment_received')->count());
    }

    public function test_a_paid_payment_is_not_asked_about_again(): void
    {
        Http::fake();
        $booking = $this->makeBooking('paid');
        $this->makePaidPayment($booking, 10, ['gateway_ref' => 'cs_done']);

        $this->deliver('checkout.session.completed', ['id' => 'cs_done'])->assertOk();

        Http::assertNothingSent();
    }

    public function test_an_unpaid_session_leaves_the_payment_pending(): void
    {
        Http::fake([self::SESSION_URL => Http::response(['id' => 'cs_test_pending', 'payment_status' => 'unpaid'])]);
        $booking = $this->makeBooking('accepted');
        $payment = $this->makePendingPayment($booking);

        $this->deliver('checkout.session.completed', ['id' => 'cs_test_pending'])->assertOk();

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('accepted', $booking->fresh()->status);
    }

    public function test_when_stripe_cannot_be_asked_the_event_is_forgotten_so_it_is_retried(): void
    {
        Http::fake([self::SESSION_URL => Http::response([], 500)]);
        $booking = $this->makeBooking('accepted');
        $this->makePendingPayment($booking);

        $this->deliver('checkout.session.completed', ['id' => 'cs_test_pending'], 'evt_retry')->assertStatus(500);

        $this->assertFalse(DB::table('stripe_events')->where('event_id', 'evt_retry')->exists());
    }

    public function test_an_expired_session_fails_the_pending_payment(): void
    {
        $booking = $this->makeBooking('accepted');
        $payment = $this->makePendingPayment($booking);

        $this->deliver('checkout.session.expired', ['id' => 'cs_test_pending', 'payment_status' => 'unpaid'])->assertOk();

        $this->assertSame('failed', $payment->fresh()->status);
    }

    public function test_an_expired_session_never_undoes_a_paid_payment(): void
    {
        $booking = $this->makeBooking('paid');
        $payment = $this->makePaidPayment($booking, 10, ['gateway_ref' => 'cs_paid']);

        $this->deliver('checkout.session.expired', ['id' => 'cs_paid', 'payment_status' => 'unpaid'])->assertOk();

        $this->assertSame('paid', $payment->fresh()->status);
    }

    public function test_a_refund_that_stripe_reports_failed_is_marked_failed_and_the_admin_is_told(): void
    {
        $admin = $this->makeUser('admin');
        $booking = $this->makeBooking('cancelled');
        $original = $this->makePaidPayment($booking);
        $refund = Payment::create([
            'booking_id' => $booking->id, 'refund_of_id' => $original->id, 'amount' => 10,
            'type' => 'refund', 'status' => 'refunded', 'gateway_ref' => 're_web',
        ]);

        $this->deliver('refund.updated', ['id' => 're_web', 'status' => 'failed'])->assertOk();

        $this->assertSame('failed', $refund->fresh()->status);
        $this->assertTrue(Notification::where('user_id', $admin->id)->where('type', 'refund_failed')->exists());
    }

    public function test_a_refund_that_stripe_reports_succeeded_is_marked_refunded(): void
    {
        $booking = $this->makeBooking('cancelled');
        $original = $this->makePaidPayment($booking);
        $refund = Payment::create([
            'booking_id' => $booking->id, 'refund_of_id' => $original->id, 'amount' => 10,
            'type' => 'refund', 'status' => 'pending',
        ]);

        $this->deliver('refund.updated', [
            'id' => 're_ok', 'status' => 'succeeded', 'metadata' => ['payment_id' => (string) $refund->id],
        ])->assertOk();

        $refund->refresh();
        $this->assertSame('refunded', $refund->status);
        $this->assertSame('re_ok', $refund->gateway_ref);
    }

    public function test_a_refund_made_by_hand_in_the_stripe_dashboard_is_recorded(): void
    {
        $booking = $this->makeBooking('paid');
        $original = $this->makePaidPayment($booking, 10);

        $this->deliver('refund.created', [
            'id' => 're_hand', 'status' => 'succeeded', 'amount' => 705,
            'payment_intent' => $original->gateway_data['payment_intent'],
        ])->assertOk();

        $refund = Payment::where('type', 'refund')->first();
        $this->assertNotNull($refund);
        $this->assertSame('refunded', $refund->status);
        $this->assertSame($original->id, $refund->refund_of_id);
        $this->assertEquals(round(705 / 100 / StripeCheckout::USD_PER_JOD, 3), $refund->amount);
    }

    public function test_a_refund_we_already_know_is_not_recorded_twice(): void
    {
        $booking = $this->makeBooking('cancelled');
        $original = $this->makePaidPayment($booking);
        Payment::create([
            'booking_id' => $booking->id, 'refund_of_id' => $original->id, 'amount' => 10,
            'type' => 'refund', 'status' => 'refunded', 'gateway_ref' => 're_known',
        ]);

        $this->deliver('refund.created', [
            'id' => 're_known', 'status' => 'succeeded', 'amount' => 1410,
            'payment_intent' => $original->gateway_data['payment_intent'],
        ])->assertOk();

        $this->assertSame(1, Payment::where('type', 'refund')->count());
    }

    public function test_a_dispute_tells_the_admin(): void
    {
        $admin = $this->makeUser('admin');

        $this->deliver('charge.dispute.created', ['id' => 'dp_1', 'amount' => 1410, 'reason' => 'fraudulent'])->assertOk();

        $this->assertTrue(Notification::where('user_id', $admin->id)->where('type', 'dispute_created')->exists());
    }
}
