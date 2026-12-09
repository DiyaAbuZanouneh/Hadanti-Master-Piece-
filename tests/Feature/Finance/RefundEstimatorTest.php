<?php

namespace Tests\Feature\Finance;

use App\Models\Payment;
use App\Services\RefundEstimator;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Scenario;
use Tests\TestCase;

class RefundEstimatorTest extends TestCase
{
    use RefreshDatabase, Scenario;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-10 10:00:00');
    }

    private function estimate($booking): array
    {
        return app(RefundEstimator::class)->estimate($booking->fresh(), $this->setPolicy(7, 50), now('Asia/Amman'));
    }

    public function test_full_refund_when_the_start_is_far_enough(): void
    {
        $booking = $this->makeBooking('paid', ['start_date' => '2026-12-20']);
        $this->makePaidPayment($booking, 10);

        $result = $this->estimate($booking);

        $this->assertEquals(100, $result['percent']);
        $this->assertEquals(10, $result['amount']);
    }

    public function test_partial_refund_when_the_start_is_close(): void
    {
        $booking = $this->makeBooking('paid', ['start_date' => '2026-12-13']);
        $this->makePaidPayment($booking, 10);

        $result = $this->estimate($booking);

        $this->assertEquals(50, $result['percent']);
        $this->assertEquals(5, $result['amount']);
    }

    public function test_exactly_at_the_full_refund_limit_is_still_full(): void
    {
        $booking = $this->makeBooking('paid', ['start_date' => '2026-12-17']);
        $this->makePaidPayment($booking, 10);

        $this->assertEquals(100, $this->estimate($booking)['percent']);
    }

    public function test_nothing_comes_back_for_a_daily_booking_that_has_started(): void
    {
        $booking = $this->makeBooking('paid', ['start_date' => '2026-12-10']);
        $this->makePaidPayment($booking, 10);

        $this->assertEquals(0, $this->estimate($booking)['amount']);
    }

    public function test_started_subscription_returns_the_partial_share_of_the_days_left(): void
    {
        // 2026-12-01 to 2026-12-31: 31 days, 21 of them after the 10th
        $booking = $this->makeBooking('paid', ['type' => 'monthly', 'start_date' => '2026-12-01']);
        $this->makePaidPayment($booking, 100);

        $result = $this->estimate($booking);

        $this->assertEquals(31, $result['total_days']);
        $this->assertEquals(21, $result['remaining_days']);
        $this->assertEquals(50, $result['percent']);
        $this->assertEquals(round(100 * 21 / 31 * 50 / 100, 3), $result['amount']);
    }

    public function test_money_already_refunded_or_on_its_way_is_not_returned_again(): void
    {
        $booking = $this->makeBooking('paid', ['start_date' => '2026-12-20']);
        $this->makePaidPayment($booking, 10);

        Payment::create(['booking_id' => $booking->id, 'amount' => 4, 'type' => 'refund', 'status' => 'refunded']);
        Payment::create(['booking_id' => $booking->id, 'amount' => 3, 'type' => 'refund', 'status' => 'pending']);

        $this->assertEquals(3, $this->estimate($booking)['amount']);
    }

    public function test_a_failed_refund_does_not_reduce_what_is_left(): void
    {
        $booking = $this->makeBooking('paid', ['start_date' => '2026-12-20']);
        $this->makePaidPayment($booking, 10);

        Payment::create(['booking_id' => $booking->id, 'amount' => 4, 'type' => 'refund', 'status' => 'failed']);

        $this->assertEquals(10, $this->estimate($booking)['amount']);
    }

    public function test_an_unpaid_booking_returns_nothing(): void
    {
        $booking = $this->makeBooking('accepted', ['start_date' => '2026-12-20']);

        $this->assertEquals(0, $this->estimate($booking)['amount']);
    }
}
