<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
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

        // Only completed bookings count as earnings
        $completed = $nursery->bookings()->where('status', 'completed');

        $totals = (clone $completed)
            ->selectRaw('COUNT(*) as count')
            ->selectRaw('COALESCE(SUM(price), 0) as total')
            ->selectRaw('COALESCE(SUM(ROUND(price * commission_rate / 100, 3)), 0) as commission')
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
            'bookings'    => $completed
                ->select('id', 'child_id', 'type', 'start_date', 'end_date', 'price', 'commission_rate')
                ->selectRaw('ROUND(price * commission_rate / 100, 3) as commission')
                ->selectRaw('price - ROUND(price * commission_rate / 100, 3) as net')
                ->with('child:id,name')
                ->latest('end_date')
                ->paginate(10),
        ]);
    }
}