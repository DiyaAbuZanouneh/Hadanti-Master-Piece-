<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Notification;
use App\Models\Payment;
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

        DB::transaction(function () use ($payment, $session) {
            $booking = Booking::lockForUpdate()->find($payment->booking_id);
            $payment->refresh();

            if ($payment->status === 'paid') {
                return;
            }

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

            // The parent's receipt; the check above keeps it to one per payment
            Notification::create([
                'user_id' => $booking->parent_id,
                'type'    => 'payment_received',
                'title'   => 'Payment received',
                'body'    => "#{$booking->id} - {$booking->nursery->name} - {$payment->amount} JOD",
                'link'    => '/parent/bookings',
            ]);
        });

        return true;
    }

    public function client(): PendingRequest
    {
        return Http::baseUrl('https://api.stripe.com/v1')
            ->withToken(config('services.stripe.secret'))
            ->asForm()
            ->timeout(20);
    }
}
