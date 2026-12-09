<?php

namespace Tests\Feature\Finance;

use App\Models\Notification;
use App\Models\Payment;
use App\Services\BookingCancellation;
use App\Services\RefundService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\Scenario;
use Tests\TestCase;

class RefundServiceTest extends TestCase
{
    use RefreshDatabase, Scenario;

    private const REFUNDS_URL = 'https://api.stripe.com/v1/refunds';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-10 10:00:00');
    }

    private function pendingRefund(float $amount = 10, float $paid = 10): Payment
    {
        $booking = $this->makeBooking('cancelled');
        $original = $this->makePaidPayment($booking, $paid);

        return app(RefundService::class)->record($booking, $amount, null, $original);
    }

    public function test_nothing_is_recorded_for_a_zero_amount(): void
    {
        $booking = $this->makeBooking('paid');
        $this->makePaidPayment($booking);

        $this->assertNull(app(RefundService::class)->record($booking, 0, null));
        $this->assertSame(0, Payment::where('type', 'refund')->count());
    }

    public function test_a_refund_is_recorded_pending_and_linked_to_the_paid_payment(): void
    {
        $booking = $this->makeBooking('paid');
        $paid = $this->makePaidPayment($booking, 10);

        $refund = app(RefundService::class)->record($booking, 4, $this->makeUser('admin')->id);

        $this->assertSame('pending', $refund->status);
        $this->assertSame('refund', $refund->type);
        $this->assertSame($paid->id, $refund->refund_of_id);
        $this->assertEquals(4, $refund->amount);
    }

    public function test_a_successful_refund_is_marked_refunded_with_stripe_id(): void
    {
        Http::fake([self::REFUNDS_URL => Http::response(['id' => 're_1', 'status' => 'succeeded'])]);
        $refund = $this->pendingRefund(10, 10);

        app(RefundService::class)->process($refund);

        $refund->refresh();
        $this->assertSame('refunded', $refund->status);
        $this->assertSame('re_1', $refund->gateway_ref);

        Http::assertSent(fn (Request $request) => $request->url() === self::REFUNDS_URL
            && $request['amount'] == 1410
            && str_starts_with($request['payment_intent'], 'pi_test_')
            && $request->header('Idempotency-Key')[0] === 'refund-' . $refund->id . '-0');
    }

    public function test_a_partial_refund_is_sent_in_proportion_to_the_charge(): void
    {
        Http::fake([self::REFUNDS_URL => Http::response(['id' => 're_2', 'status' => 'succeeded'])]);
        $refund = $this->pendingRefund(5, 10);

        app(RefundService::class)->process($refund);

        Http::assertSent(fn (Request $request) => $request['amount'] == 705);
    }

    public function test_a_refund_that_is_not_pending_is_never_sent(): void
    {
        Http::fake();
        $refund = $this->pendingRefund();
        $refund->update(['status' => 'refunded']);

        app(RefundService::class)->process($refund);

        Http::assertNothingSent();
    }

    public function test_stripe_refusing_marks_the_refund_failed_and_tells_the_admin(): void
    {
        $admin = $this->makeUser('admin');
        Http::fake([self::REFUNDS_URL => Http::response(['error' => ['code' => 'charge_already_refunded', 'message' => 'Already refunded']], 400)]);
        $refund = $this->pendingRefund();

        app(RefundService::class)->process($refund);

        $refund->refresh();
        $this->assertSame('failed', $refund->status);
        $this->assertSame('charge_already_refunded', $refund->gateway_data['error']);
        $this->assertTrue(Notification::where('user_id', $admin->id)->where('type', 'refund_failed')->exists());
    }

    public function test_stripe_being_down_leaves_the_refund_pending(): void
    {
        Http::fake([self::REFUNDS_URL => Http::response([], 503)]);
        $refund = $this->pendingRefund();

        app(RefundService::class)->process($refund);

        $refund->refresh();
        $this->assertSame('pending', $refund->status);
        $this->assertSame(1, $refund->gateway_data['attempts']);
    }

    public function test_no_connection_leaves_the_refund_pending(): void
    {
        Http::fake(fn () => throw new ConnectionException('no network'));
        $refund = $this->pendingRefund();

        app(RefundService::class)->process($refund);

        $this->assertSame('pending', $refund->fresh()->status);
    }

    public function test_after_five_failed_tries_the_refund_fails(): void
    {
        $admin = $this->makeUser('admin');
        Http::fake([self::REFUNDS_URL => Http::response([], 500)]);
        $refund = $this->pendingRefund();

        for ($i = 0; $i < RefundService::MAX_ATTEMPTS; $i++) {
            app(RefundService::class)->process($refund);
        }

        $this->assertSame('failed', $refund->fresh()->status);
        $this->assertTrue(Notification::where('user_id', $admin->id)->where('type', 'refund_failed')->exists());
    }

    public function test_a_refund_without_a_stripe_payment_fails_at_once(): void
    {
        Http::fake();
        $booking = $this->makeBooking('cancelled');
        $original = $this->makePaidPayment($booking, 10, ['gateway_data' => []]);
        $refund = app(RefundService::class)->record($booking, 10, null, $original);

        app(RefundService::class)->process($refund);

        $this->assertSame('failed', $refund->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_the_admin_can_retry_only_a_failed_refund_with_a_new_idempotency_key(): void
    {
        Http::fakeSequence(self::REFUNDS_URL)
            ->push(['error' => ['code' => 'api_error', 'message' => 'x']], 400)
            ->push(['id' => 're_9', 'status' => 'succeeded']);
        $refund = $this->pendingRefund();

        app(RefundService::class)->process($refund);
        $this->assertSame('failed', $refund->fresh()->status);

        $this->assertTrue(app(RefundService::class)->retry($refund->fresh()));
        $this->assertSame('refunded', $refund->fresh()->status);
        $this->assertFalse(app(RefundService::class)->retry($refund->fresh()));

        Http::assertSent(fn (Request $request) => $request->header('Idempotency-Key')[0] === 'refund-' . $refund->id . '-1');
    }

    public function test_the_retry_command_sends_only_old_pending_refunds(): void
    {
        Http::fake([self::REFUNDS_URL => Http::response(['id' => 're_3', 'status' => 'succeeded'])]);
        $old = $this->pendingRefund();
        $old->forceFill(['created_at' => now()->subMinutes(10)])->save();
        $fresh = $this->pendingRefund();

        $this->artisan('refunds:retry')->assertSuccessful();

        $this->assertSame('refunded', $old->fresh()->status);
        $this->assertSame('pending', $fresh->fresh()->status);
    }

    public function test_cancelling_by_the_nursery_before_the_start_refunds_everything_through_stripe(): void
    {
        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions*' => Http::response([]),
            self::REFUNDS_URL => Http::response(['id' => 're_4', 'status' => 'succeeded']),
        ]);

        $booking = $this->makeBooking('paid', ['start_date' => '2026-12-20']);
        $this->makePaidPayment($booking, 10);

        $result = app(BookingCancellation::class)->byNursery($booking, 'Closed for repairs', $booking->nursery->owner_id);

        $this->assertEquals(10, $result['refund']);
        $this->assertSame('cancelled', $booking->fresh()->status);

        $refund = Payment::where('type', 'refund')->first();
        $this->assertSame('refunded', $refund->status);
        $this->assertEquals(10, $refund->amount);
        $this->assertTrue(Notification::where('user_id', $booking->parent_id)->where('type', 'booking_refunded')->exists());
    }

    public function test_the_cancellation_stands_even_when_stripe_is_down(): void
    {
        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions*' => Http::response([]),
            self::REFUNDS_URL => Http::response([], 503),
        ]);

        $booking = $this->makeBooking('paid', ['start_date' => '2026-12-20']);
        $this->makePaidPayment($booking, 10);

        $result = app(BookingCancellation::class)->byNursery($booking, 'Closed', $booking->nursery->owner_id);

        $this->assertEquals(10, $result['refund']);
        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame('pending', Payment::where('type', 'refund')->first()->status);
    }

    public function test_a_second_cancellation_does_not_refund_twice(): void
    {
        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions*' => Http::response([]),
            self::REFUNDS_URL => Http::response(['id' => 're_5', 'status' => 'succeeded']),
        ]);

        $booking = $this->makeBooking('paid', ['start_date' => '2026-12-20']);
        $this->makePaidPayment($booking, 10);
        $service = app(BookingCancellation::class);

        $service->byNursery($booking, 'Closed', $booking->nursery->owner_id);
        $second = $service->byNursery($booking->fresh(), 'Closed again', $booking->nursery->owner_id);

        $this->assertSame('not_cancellable', $second['error']);
        $this->assertSame(1, Payment::where('type', 'refund')->count());
    }
}
