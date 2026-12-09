<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\User;
use App\Observers\AdminNotificationObserver;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

// Stripe Checkout calls shared by the payment page, cancellations and the expiry job
class StripeCheckout
{
    // The dinar is pegged to the dollar; the account charges in US dollars
    public const USD_PER_JOD = 1.41044;

    // Closes the unfinished payment pages of a booking; true when one of them turns out to be paid
    public function closeOpen(Booking $booking): bool
    {
        $attempts = $booking->payments()->where('status', 'pending')->where('gateway_ref', 'like', 'cs_%')->get();

        foreach ($attempts as $attempt) {
            if ($this->settle($attempt)) {
                return true;
            }

            $response = $this->client()->post("checkout/sessions/{$attempt->gateway_ref}/expire");

            // Stripe is down: the page may still be open, so nothing is decided
            if ($response->serverError()) {
                $response->throw();
            }

            // Refused when it is already closed, which includes being paid a moment ago
            if ($response->failed() && $this->settle($attempt)) {
                return true;
            }

            $attempt->update(['status' => 'failed']);
        }

        return false;
    }

    // Stripe is asked whether the money was paid, and the booking is updated once
    public function settle(Payment $payment): bool
    {
        $session = $this->client()->get("checkout/sessions/{$payment->gateway_ref}")->throw()->json();

        if (($session['payment_status'] ?? null) !== 'paid') {
            return false;
        }

        $lateRefund = null;

        DB::transaction(function () use ($payment, $session, &$lateRefund) {
            $booking = Booking::lockForUpdate()->find($payment->booking_id);
            $payment->refresh();

            if ($payment->status === 'paid') {
                return;
            }

            // Paid after the booking was cancelled, expired or already paid: the money goes back in full
            $late = $booking->status !== 'accepted';

            $payment->update([
                'status'       => 'paid',
                // The charged cents are kept, so a full refund returns exactly what was taken
                'gateway_data' => [
                    'payment_intent' => $session['payment_intent'] ?? null,
                    'amount_cents'   => $session['amount_total'] ?? null,
                ],
            ]);

            if ($booking->status === 'accepted') {
                $booking->update(['status' => 'paid', 'paid_at' => now()]);
            }

            // The admin is told only once the money is really paid
            app(AdminNotificationObserver::class)->created($payment);

            if ($late) {
                $lateRefund = $this->refundLate($payment, $booking);

                return;
            }

            // The parent's receipt; the check above keeps it to one per payment
            Notification::create([
                'user_id' => $booking->parent_id,
                'type'    => 'payment_received',
                'title'   => 'Payment received',
                'body'    => "#{$booking->id} - {$booking->nursery->name} - {$payment->amount} JOD",
                'link'    => '/parent/bookings',
            ]);
        });

        // Stripe is asked after the transaction has ended, and the refund is retried if it is slow
        if ($lateRefund) {
            app(RefundService::class)->process($lateRefund);
        }

        return true;
    }

    // Call inside the transaction: the full refund of a payment that came too late, and the notices about it
    private function refundLate(Payment $payment, Booking $booking): ?Payment
    {
        if (Payment::where('type', 'refund')->where('refund_of_id', $payment->id)->exists()) {
            return null;
        }

        $refund = app(RefundService::class)->record($booking, (float) $payment->amount, null, $payment);

        Notification::create([
            'user_id' => $booking->parent_id,
            'type'    => 'late_payment_refunded',
            'title'   => 'Payment refunded, the booking is not active',
            'body'    => "#{$booking->id} - {$booking->nursery->name} - {$payment->amount} JOD",
            'link'    => '/parent/payments',
        ]);

        foreach (User::where('role', 'admin')->where('status', 'active')->pluck('id') as $adminId) {
            Notification::create([
                'user_id' => $adminId,
                'type'    => 'late_payment',
                'title'   => 'Late payment refunded automatically',
                'body'    => "#{$booking->id} - {$payment->amount} JOD ({$booking->status})",
                'link'    => '/admin/payments',
            ]);
        }

        return $refund;
    }

    public function client(): PendingRequest
    {
        return Http::baseUrl('https://api.stripe.com/v1')
            ->withToken(config('services.stripe.secret'))
            ->asForm()
            ->timeout(20);
    }
}
