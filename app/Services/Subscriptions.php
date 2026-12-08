<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Child;
use App\Models\Classroom;
use App\Models\CommissionSetting;
use App\Models\Nursery;
use Illuminate\Support\Facades\DB;

// Used when a subscription renews and when a suspended child comes back
class Subscriptions
{
    // Saves the month as accepted and waiting for payment; returns why when it cannot
    public function reserve(Booking $booking): ?string
    {
        return DB::transaction(function () use ($booking) {
            // The same locks as booking and accepting, so a seat is not given twice
            Child::whereKey($booking->child_id)->lockForUpdate()->first();
            $classroom = Classroom::lockForUpdate()->find($booking->classroom_id);

            $nursery = Nursery::bookable($booking->end_date->toDateString())->find($booking->nursery_id);

            if (! $nursery?->monthly_price) {
                return 'nursery_unavailable';
            }

            if (! $classroom) {
                return 'classroom_gone';
            }

            if (! $booking->fitsAgeGroup($classroom)) {
                return 'age_mismatch';
            }

            if ($booking->isClassroomFull($classroom)) {
                return 'classroom_full';
            }

            if ($booking->childIsBusy()) {
                return 'already_booked';
            }

            $booking->fill([
                'price'           => $nursery->monthly_price,
                'commission_rate' => CommissionSetting::current()->default_rate,
                'status'          => 'accepted',
                'accepted_at'     => now(),
            ])->save();

            return null;
        });
    }
}
