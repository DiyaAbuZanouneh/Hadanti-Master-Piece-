<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ProfitController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $month = $request->input('month') ?? now()->format('Y-m');
        $start = Carbon::createFromFormat('!Y-m', $month);

        $rows = Payment::settled()
            ->join('bookings', 'bookings.id', '=', 'payments.booking_id')
            ->join('nurseries', 'nurseries.id', '=', 'bookings.nursery_id')
            ->whereBetween('payments.created_at', [$start, $start->copy()->endOfMonth()])
            ->groupBy('nurseries.id', 'nurseries.name')
            ->selectRaw("
                nurseries.id AS nursery_id,
                nurseries.name AS nursery_name,
                SUM(CASE WHEN payments.type = 'payment' THEN payments.amount ELSE 0 END) AS paid,
                SUM(CASE WHEN payments.type = 'refund' THEN payments.amount ELSE 0 END) AS refunded,
                SUM(" . Payment::COMMISSION_SQL . ") AS commission
            ")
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