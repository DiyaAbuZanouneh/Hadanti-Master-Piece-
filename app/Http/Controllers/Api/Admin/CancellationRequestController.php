<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\CancellationPolicy;
use App\Models\Notification;
use App\Models\Ticket;
use App\Services\RefundService;
use App\Services\StripeCheckout;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Mail\TicketReplied;
use Illuminate\Support\Facades\Mail;


class CancellationRequestController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', 'in:open,in_progress,closed'],
        ]);

        $policy = CancellationPolicy::current();

        $tickets = Ticket::with(
            'user:id,name,email',
            'booking:id,child_id,nursery_id,type,start_date,end_date,days_of_week,price,status',
            'booking.child:id,name',
            'booking.nursery:id,name',
            'booking.payments:id,booking_id,amount,type,status'
        )
            ->where('category', 'cancellation')
            ->whereNotNull('booking_id')
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(10)
            ->through(function (Ticket $ticket) use ($policy) {
                $ticket->setAttribute(
                    'refund_preview',
                    $ticket->status === 'closed' ? null : $this->calculateRefund($ticket, $policy)
                );

                return $ticket;
            });

        return response()->json($tickets);
    }

    public function approve(Request $request, Ticket $ticket, StripeCheckout $checkout, RefundService $refunds): JsonResponse
    {
        $data = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        // Nobody can pay a cancelled booking; a payment already made is recorded before the refund
        if ($ticket->category === 'cancellation' && $ticket->status !== 'closed' && $ticket->booking) {
            $checkout->closeOpen($ticket->booking);

            foreach ($ticket->booking->renewals()->where('status', 'accepted')->get() as $renewal) {
                $checkout->closeOpen($renewal);
            }
        }

        $pending = null;

        $refund = DB::transaction(function () use ($request, $ticket, $data, $refunds, &$pending) {
            $ticket = $this->lockOpenRequest($ticket);
            $booking = $ticket->booking()->lockForUpdate()->first();

            abort_unless(
                in_array($booking->status, ['pending', 'accepted', 'paid'], true),
                409,
                'This booking cannot be cancelled'
            );

            $ticket->setRelation('booking', $booking);
            $refund = $this->calculateRefund($ticket, CancellationPolicy::current());

            // Written as pending here; Stripe is asked after the transaction ends
            $pending = $refunds->record($booking, $refund['amount'], $request->user()->id);

            $booking->update(['status' => 'cancelled']);

            // The next month goes with it: an unpaid renewal is cancelled, a suspended child leaves the list
            $booking->renewals()->where('status', 'accepted')->update(['status' => 'cancelled']);
            $booking->renewals()->where('status', 'expired')->update(['removed_at' => now()]);
            $this->closeTicket($ticket, $request, $data['admin_note'] ?? null);

            if ($refund['amount'] > 0) {
                $amount = number_format($refund['amount'], 3, '.', '');
                $this->notifyParent($booking, 'booking_refunded', 'Booking cancelled, refund recorded', "{$amount} JOD");
            } else {
                $this->notifyParent($booking, 'booking_cancelled', 'Booking cancelled');
            }

            return $refund;
        });

        // The cancellation stands even when Stripe is slow: the refund is retried later
        if ($pending) {
            $refunds->process($pending);
        }

        $this->sendDecision($ticket, 'approved', $refund['amount']);

        return response()->json([
            'message' => 'Cancellation approved',
            'refund'  => $refund,
        ]);
    }

    public function reject(Request $request, Ticket $ticket): JsonResponse
    {
        $data = $request->validate([
            'admin_note' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $ticket, $data) {
            $locked = $this->lockOpenRequest($ticket);
            $this->closeTicket($locked, $request, $data['admin_note']);
            $this->notifyParent($locked->booking, 'cancellation_rejected', 'Cancellation request rejected');
        });

        $this->sendDecision($ticket, 'rejected');

        return response()->json([
            'message' => 'Cancellation rejected',
        ]);
    }

    private function sendDecision(Ticket $ticket, string $decision, float $refund = 0): void
    {
        $ticket->refresh();

        rescue(fn () => Mail::to($ticket->user->email)->send(new TicketReplied($ticket, $decision, $refund)));
    }

    private function notifyParent(Booking $booking, string $type, string $title, ?string $detail = null): void
    {
        Notification::create([
            'user_id' => $booking->parent_id,
            'type'    => $type,
            'title'   => $title,
            'body'    => implode(' - ', array_filter(["#{$booking->id}", $booking->nursery->name, $detail])),
            'link'    => '/parent/bookings',
        ]);
    }

    private function lockOpenRequest(Ticket $ticket): Ticket
    {
        $ticket = Ticket::lockForUpdate()->findOrFail($ticket->id);

        abort_unless($ticket->category === 'cancellation' && $ticket->booking_id, 404);
        abort_if($ticket->status === 'closed', 409, 'This request was already processed');

        return $ticket;
    }

    private function closeTicket(Ticket $ticket, Request $request, ?string $note): void
    {
        $ticket->update([
            'status'     => 'closed',
            'admin_note' => $note,
            'closed_by'  => $request->user()->id,
            'closed_at'  => now(),
        ]);
    }

    private function calculateRefund(Ticket $ticket, CancellationPolicy $policy): array
    {
        $booking = $ticket->booking;
        $payments = $booking->payments;

        $paid = (float) $payments->where('type', 'payment')->where('status', 'paid')->sum('amount');
        // A refund still on its way counts, so the same money is never returned twice
        $refunded = (float) $payments->where('type', 'refund')->whereIn('status', ['refunded', 'pending'])->sum('amount');
        $requestedAt = $ticket->created_at->copy()->timezone('Asia/Amman');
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