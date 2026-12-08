<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ProfitController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $month = $request->input('month') ?? now()->format('Y-m');
        $start = Carbon::createFromFormat('!Y-m', $month);

        // The same earnings the owner sees, grouped by nursery
        $rows = Booking::earned()
            ->join('nurseries', 'nurseries.id', '=', 'bookings.nursery_id')
            ->whereBetween(DB::raw(Booking::EARNED_ON_SQL), [
                $start->toDateString(),
                $start->copy()->endOfMonth()->toDateString(),
            ])
            ->groupBy('nurseries.id', 'nurseries.name')
            ->selectRaw('
                nurseries.id AS nursery_id,
                nurseries.name AS nursery_name,
                SUM(' . Booking::GROSS_SQL . ') AS paid,
                SUM(' . Booking::REFUNDED_SQL . ') AS refunded,
                SUM(' . Booking::COMMISSION_SQL . ') AS commission
            ')
            ->orderByDesc('commission')
            ->toBase()
            ->get()
            ->map(fn ($row) => [
                'nursery_id'   => $row->nursery_id,
                'nursery_name' => $row->nursery_name,
                'paid'         => round((float) $row->paid, 3),
                'refunded'     => round((float) $row->refunded, 3),
                'net'          => round($row->paid - $row->refunded, 3),
                'commission'   => round((float) $row->commission, 3),
            ]);

        return response()->json([
            'month'  => $month,
            'rows'   => $rows,
            'totals' => [
                'paid'       => round($rows->sum('paid'), 3),
                'refunded'   => round($rows->sum('refunded'), 3),
                'net'        => round($rows->sum('net'), 3),
                'commission' => round($rows->sum('commission'), 3),
            ],
        ]);
    }
}