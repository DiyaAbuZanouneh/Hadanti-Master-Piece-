<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\RefundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    // The admin asks Stripe again for a refund that failed
    public function retryRefund(Payment $payment, RefundService $refunds): JsonResponse
    {
        if (! $refunds->retry($payment)) {
            return response()->json(['message' => 'Only a failed refund can be retried', 'code' => 'not_failed'], 409);
        }

        return response()->json(['message' => 'Refund sent again', 'payment' => $payment->fresh()]);
    }

    public function index(Request $request): JsonResponse
    {

        $request->validate([
            'status' => ['nullable', 'in:pending,paid,failed,refunded'],
            'type'   => ['nullable', 'in:payment,refund'],
            'search' => ['nullable', 'string', 'max:100'],
            'from'   => ['nullable', 'date_format:Y-m-d'],
            'to'     => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
        ]);

        $query = Payment::select(['id', 'booking_id', 'amount', 'type', 'status', 'gateway_ref', 'gateway_data', 'created_at'])
            ->with('booking:id,parent_id,nursery_id', 'booking.parent:id,name', 'booking.nursery:id,name')
            ->when($request->type, fn ($q, $type) => $q->where('type', $type))
            ->when($request->from, fn ($q, $from) => $q->whereDate('created_at', '>=', $from))
            ->when($request->to, fn ($q, $to) => $q->whereDate('created_at', '<=', $to))
            ->when($request->search, function ($q, $search) {
                $match = fn ($related) => $related->where('name', 'like', "%{$search}%");

                $q->where(function ($q) use ($search, $match) {
                    $q->where('gateway_ref', 'like', "%{$search}%")
                      ->orWhereHas('booking.parent', $match)
                      ->orWhereHas('booking.nursery', $match);
                });
            });

        $tabs = $this->tabCounts($query, 'status');

        $payments = $query
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(6);


        $sum = fn (string $type, string $status) => round(
            (float) Payment::where('type', $type)->where('status', $status)->sum('amount'),
            3
        );

        $received = $sum('payment', 'paid');
        $refunded = $sum('refund', 'refunded');

        return response()->json($payments->toArray() + [
            'counts' => $tabs,
            'summary' => [
                'received' => $received,
                'refunded' => $refunded,
                'net'      => round($received - $refunded, 3),
                'pending'  => $sum('payment', 'pending'),
            ],
        ]);

    }
}
