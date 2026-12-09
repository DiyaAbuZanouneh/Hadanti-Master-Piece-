<?php

namespace App\Http\Controllers\Api\Parents;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Read-only list of what the parent paid and got back; the payment flow itself lives in PaymentController
class PaymentHistoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(['type' => ['nullable', 'in:payment,refund']]);

        $mine = fn () => $this->settled($request);

        $totals = $mine()->selectRaw(
            "COALESCE(SUM(CASE WHEN payments.type = 'payment' THEN payments.amount END), 0) as paid,
             COALESCE(SUM(CASE WHEN payments.type = 'refund' THEN payments.amount END), 0) as refunded"
        )->first();

        // The list also shows a refund that is still on its way
        $payments = $this->visible($request)
            ->when($request->type, fn ($q, $type) => $q->where('payments.type', $type))
            ->with('booking:id,child_id,nursery_id', 'booking.child:id,name', 'booking.nursery:id,name')
            ->select('payments.id', 'payments.booking_id', 'payments.amount', 'payments.type', 'payments.status', 'payments.created_at')
            ->latest('payments.id')
            ->paginate(15);

        return response()->json([
            'summary'  => [
                'paid'     => (float) $totals->paid,
                'refunded' => (float) $totals->refunded,
                'net'      => (float) $totals->paid - (float) $totals->refunded,
            ],
            'payments' => $payments,
        ]);
    }

    public function receipt(Request $request, int $payment): JsonResponse
    {
        $record = $this->settled($request)
            ->with('booking.child:id,name', 'booking.nursery:id,name,region')
            ->findOrFail($payment);

        // Gateway references and raw data stay on the server
        return response()->json([
            'receipt' => [
                'number'     => 'R-' . str_pad((string) $record->id, 6, '0', STR_PAD_LEFT),
                'date'       => $record->created_at,
                'type'       => $record->type,
                'amount'     => $record->amount,
                'parent'     => $request->user()->name,
                'nursery'    => $record->booking->nursery?->name,
                'child'      => $record->booking->child?->name,
                'booking_id' => $record->booking_id,
                'start_date' => $record->booking->start_date,
                'end_date'   => $record->booking->end_date,
            ],
        ]);
    }

    private function visible(Request $request)
    {
        return Payment::query()
            ->whereHas('booking', fn ($q) => $q->where('parent_id', $request->user()->id))
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('payments.type', 'payment')->where('payments.status', 'paid'))
                ->orWhere(fn ($q) => $q->where('payments.type', 'refund')->whereIn('payments.status', ['refunded', 'pending'])));
    }

    // Only the parent's own bookings, and only payments and refunds that really happened
    private function settled(Request $request)
    {
        return Payment::settled()
            ->whereHas('booking', fn ($q) => $q->where('parent_id', $request->user()->id));
    }
}
