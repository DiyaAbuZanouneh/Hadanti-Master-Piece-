<?php

namespace Tests\Feature\Finance;

use App\Models\Notification;
use App\Models\Payment;
use App\Services\StripeCheckout;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\Scenario;
use Tests\TestCase;

class LatePaymentTest extends TestCase
{
    use RefreshDatabase, Scenario;

    private const SESSION_URL = 'https://api.stripe.com/v1/checkout/sessions/*';
    private const REFUNDS_URL = 'https://api.stripe.com/v1/refunds';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-10 10:00:00');
    }

    // Stripe says the session was paid; the refund call answers with the given status
    private function fakeStripe(int $refundStatus = 200): void
    {
        Http::fake([
            self::SESSION_URL => Http::response([
                'id' => 'cs_test_pending', 'payment_status' => 'paid', 'payment_intent' => 'pi_late', 'amount_total' => 1410,
            ]),
            self::REFUNDS_URL => $refundStatus === 200
                ? Http::response(['id' => 're_late', 'status' => 'succeeded'])
                : Http::response([], $refundStatus),
        ]);
    }

    public function test_a_payment_for_a_cancelled_booking_is_refunded_in_full_at_once(): void
    {
        $this->fakeStripe();
        $admin = $this->makeUser('admin');
        $booking = $this->makeBooking('cancelled');
        $payment = $this->makePendingPayment($booking);

        $this->assertTrue(app(StripeCheckout::class)->settle($payment));

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('cancelled', $booking->fresh()->status);

        $refund = Payment::where('type', 'refund')->first();
        $this->assertNotNull($refund);
        $this->assertSame($payment->id, $refund->refund_of_id);
        $this->assertEquals(10, $refund->amount);
        $this->assertSame('refunded', $refund->status);

        $this->assertTrue(Notification::where('user_id', $booking->parent_id)->where('type', 'late_payment_refunded')->exists());
        $this->assertFalse(Notification::where('user_id', $booking->parent_id)->where('type', 'payment_received')->exists());
        $this->assertTrue(Notification::where('user_id', $admin->id)->where('type', 'late_payment')->exists());
    }

    public function test_a_rejected_booking_does_not_come_back_to_life(): void
    {
        $this->fakeStripe();
        $booking = $this->makeBooking('rejected');
        $payment = $this->makePendingPayment($booking);

        app(StripeCheckout::class)->settle($payment);

        $this->assertSame('rejected', $booking->fresh()->status);
        $this->assertSame(1, Payment::where('type', 'refund')->count());
    }

    public function test_a_second_payment_for_an_already_paid_booking_is_refunded(): void
    {
        $this->fakeStripe();
        $booking = $this->makeBooking('paid');
        $this->makePaidPayment($booking, 10, ['gateway_ref' => 'cs_first']);
        $second = $this->makePendingPayment($booking);

        app(StripeCheckout::class)->settle($second);

        $this->assertSame('paid', $booking->fresh()->status);
        $refund = Payment::where('type', 'refund')->first();
        $this->assertSame($second->id, $refund->refund_of_id);
    }

    public function test_settling_twice_refunds_once(): void
    {
        $this->fakeStripe();
        $booking = $this->makeBooking('cancelled');
        $payment = $this->makePendingPayment($booking);

        app(StripeCheckout::class)->settle($payment);
        app(StripeCheckout::class)->settle($payment->fresh());

        $this->assertSame(1, Payment::where('type', 'refund')->count());
    }

    public function test_the_refund_waits_when_stripe_is_slow_but_the_payment_is_kept(): void
    {
        $this->fakeStripe(503);
        $booking = $this->makeBooking('cancelled');
        $payment = $this->makePendingPayment($booking);

        app(StripeCheckout::class)->settle($payment);

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('pending', Payment::where('type', 'refund')->first()->status);
    }

    public function test_the_normal_payment_of_an_accepted_booking_is_not_refunded(): void
    {
        $this->fakeStripe();
        $booking = $this->makeBooking('accepted');
        $payment = $this->makePendingPayment($booking);

        app(StripeCheckout::class)->settle($payment);

        $this->assertSame('paid', $booking->fresh()->status);
        $this->assertSame(0, Payment::where('type', 'refund')->count());
        $this->assertTrue(Notification::where('user_id', $booking->parent_id)->where('type', 'payment_received')->exists());
    }
}
