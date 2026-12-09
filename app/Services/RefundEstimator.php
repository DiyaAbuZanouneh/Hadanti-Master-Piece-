<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\CancellationPolicy;
use Carbon\CarbonInterface;

// What a cancellation requested at a given moment returns, by the cancellation policy.
// The admin's decision and the parent's preview use this same calculation
class RefundEstimator
{
    public function estimate(Booking $booking, CancellationPolicy $policy, CarbonInterface $requestedAt): array
    {
        $payments = $booking->payments;

        $paid = (float) $payments->where('type', 'payment')->where('status', 'paid')->sum('amount');
        // A refund still on its way counts, so the same money is never returned twice
        $refunded = (float) $payments->where('type', 'refund')->whereIn('status', ['refunded', 'pending'])->sum('amount');
        $percent = $policy->refundPercentFor($booking->start_date, $requestedAt);
        $share = 1;
        $remaining = null;
        $total = null;

        // A subscription that already started: the partial percent of the days not used yet
        if ($booking->type === 'monthly' && $booking->start_date->toDateString() <= $requestedAt->toDateString()) {
            $total = $booking->countDays();
            $remaining = $booking->countDays($requestedAt);
            $share = $total > 0 ? $remaining / $total : 0;
            $percent = (float) $policy->partial_refund_percent;
        }

        $amount = min($paid * $share * $percent / 100, $paid - $refunded);

        return [
            'paid'           => round($paid, 3),
            'percent'        => $percent,
            'amount'         => round(max($amount, 0), 3),
            'remaining_days' => $remaining,
            'total_days'     => $total,
        ];
    }
}
