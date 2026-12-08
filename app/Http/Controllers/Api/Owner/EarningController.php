<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EarningController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $nursery = $request->user()->nursery;

        if (! $nursery) {
            return response()->json(['has_nursery' => false]);
        }

        // Completed bookings, and cancelled ones that kept some money
        $earned = $nursery->bookings()->earned();

        $totals = (clone $earned)
            ->selectRaw("COUNT(CASE WHEN bookings.status = 'completed' THEN 1 END) as count")
            ->selectRaw('COALESCE(SUM(' . Booking::NET_SQL . '), 0) as total')
            ->selectRaw('COALESCE(SUM(' . Booking::COMMISSION_SQL . '), 0) as commission')
            ->toBase()
            ->first();

        return response()->json([
            'has_nursery' => true,
            'totals'      => [
                'count'      => (int) $totals->count,
                'total'      => number_format((float) $totals->total, 3, '.', ''),
                'commission' => number_format((float) $totals->commission, 3, '.', ''),
                'net'        => number_format($totals->total - $totals->commission, 3, '.', ''),
            ],
            'bookings'    => $earned
                ->select(
                    'bookings.id', 'bookings.child_id', 'bookings.type', 'bookings.status',
                    'bookings.start_date', 'bookings.end_date', 'bookings.commission_rate'
                )
                ->selectRaw(Booking::NET_SQL . ' as amount')
                ->selectRaw(Booking::COMMISSION_SQL . ' as commission')
                ->selectRaw(Booking::NET_SQL . ' - ' . Booking::COMMISSION_SQL . ' as net')
                ->with('child:id,name')
                ->orderByRaw(Booking::EARNED_ON_SQL . ' DESC')
                ->orderByDesc('bookings.id')
                ->paginate(10),
        ]);
    }
}
