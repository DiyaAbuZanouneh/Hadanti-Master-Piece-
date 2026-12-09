<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Notification;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;
use Throwable;

// Cancelling a booking without a ticket: by the parent before any payment,
// or by the nursery with a refund. Paid bookings cancelled by the parent still go through the admin.
class BookingCancellation
{
    public function __construct(private StripeCheckout $checkout, private RefundService $refunds)
    {
    }

    // A booking nobody paid yet: nothing to refund. Returns an error code, or null when done
    public function byParent(Booking $booking): ?string
    {
        if (! in_array($booking->status, ['pending', 'accepted'], true)) {
            return 'not_cancellable';
        }

        if ($error = $this->closePayments($booking)) {
            return $error;
        }

        $accepted = DB::transaction(function () use ($booking) {
            $locked = Booking::lockForUpdate()->find($booking->id);

            // Paid or answered in the meantime
            if (! $locked || ! in_array($locked->status, ['pending', 'accepted'], true)) {
                return null;
            }

            $wasAccepted = $locked->status === 'accepted';

            $this->finish($locked);

            return $wasAccepted ? true : false;
        });

        if ($accepted === null) {
            return 'not_cancellable';
        }

        // An accepted booking had a seat, so the nursery is told
        if ($accepted) {
            Notification::create([
                'user_id' => $booking->nursery->owner_id,
                'type'    => 'booking_cancelled',
                'title'   => 'Booking cancelled',
                'body'    => "#{$booking->id} - {$booking->child->name}",
                'link'    => '/owner/bookings',
            ]);
        }

        return null;
    }

    // The nursery cancels: the unused part is refunded in full. Returns ['refund' => amount] or ['error' => code]
    public function byNursery(Booking $booking, string $reason, int $userId): array
    {
        if (! in_array($booking->status, ['accepted', 'paid'], true)) {
            return ['error' => 'not_cancellable'];
        }

        if ($error = $this->closePayments($booking)) {
            // Paid a moment ago: the refund below still covers it
            if ($error !== 'already_paid') {
                return ['error' => $error];
            }
        }

        $pending = null;

        $refund = DB::transaction(function () use ($booking, $reason, $userId, &$pending) {
            $locked = Booking::lockForUpdate()->find($booking->id);

            if (! $locked || ! in_array($locked->status, ['accepted', 'paid'], true)) {
                return null;
            }

            $amount = $this->refundFor($locked);

            // Written as pending here; Stripe is asked after the transaction ends
            $pending = $this->refunds->record($locked, $amount, $userId);

            // The reason is kept in the column the parent already reads for rejections
            $this->finish($locked, $reason);

            return $amount;
        });

        if ($refund === null) {
            return ['error' => 'not_cancellable'];
        }

        // The cancellation stands even when Stripe is slow: the refund is retried later
        if ($pending) {
            $this->refunds->process($pending);
        }

        $booking->load('nursery');

        $amount = number_format($refund, 3, '.', '');

        Notification::create([
            'user_id' => $booking->parent_id,
            'type'    => $refund > 0 ? 'booking_refunded' : 'booking_cancelled',
            'title'   => $refund > 0 ? 'Booking cancelled, refund recorded' : 'Booking cancelled',
            'body'    => implode(' - ', array_filter([
                "#{$booking->id}", $booking->nursery->name, $refund > 0 ? "{$amount} JOD" : null, $reason,
            ])),
            'link'    => '/parent/bookings',
        ]);

        return ['refund' => $refund];
    }

    // Closes the unfinished payment pages; an error code when the booking cannot be cancelled safely
    private function closePayments(Booking $booking): ?string
    {
        try {
            $paid = $this->checkout->closeOpen($booking);

            foreach ($booking->renewals()->where('status', 'accepted')->get() as $renewal) {
                $this->checkout->closeOpen($renewal);
            }
        } catch (Throwable $e) {
            // Stripe cannot be asked, and a payment page may still be open
            report($e);

            return 'payment_unavailable';
        }

        return $paid ? 'already_paid' : null;
    }

    // Marks the booking cancelled and clears what hangs on it; call inside a transaction
    private function finish(Booking $booking, ?string $reason = null): void
    {
        $booking->update(['status' => 'cancelled'] + ($reason ? ['reject_reason' => $reason] : []));

        // The next month goes with it: an unpaid renewal is cancelled, a suspended child leaves the list
        $booking->renewals()->where('status', 'accepted')->update(['status' => 'cancelled']);
        $booking->renewals()->where('status', 'expired')->update(['removed_at' => now()]);

        // A cancellation request for this booking is answered by the cancellation itself
        Ticket::where('booking_id', $booking->id)
            ->where('category', 'cancellation')
            ->where('status', '!=', 'closed')
            ->update(['status' => 'closed', 'closed_at' => now()]);
    }

    // Everything paid and not yet refunded for a booking that has not started;
    // a subscription that started gets the days that are left; a day that has come gets nothing
    private function refundFor(Booking $booking): float
    {
        $today = today('Asia/Amman');

        $payments = $booking->payments;
        $paid = (float) $payments->where('type', 'payment')->where('status', 'paid')->sum('amount');
        // A refund still on its way counts, so the same money is never returned twice
        $refunded = (float) $payments->where('type', 'refund')->whereIn('status', ['refunded', 'pending'])->sum('amount');

        if ($booking->start_date->toDateString() > $today->toDateString()) {
            $share = 1.0;
        } elseif ($booking->type === 'monthly') {
            $total = $booking->countDays();
            $share = $total > 0 ? $booking->countDays($today) / $total : 0.0;
        } else {
            $share = 0.0;
        }

        return round(max(min($paid * $share, $paid - $refunded), 0), 3);
    }
}
