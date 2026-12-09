<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\User;
use App\Services\StripeCheckout;
use App\Services\StripeWebhookVerifier;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

// Stripe tells us what happened, so a payment is not lost when the parent closes the browser
class StripeWebhookController extends Controller
{
    public function handle(Request $request, StripeWebhookVerifier $verifier, StripeCheckout $checkout): JsonResponse
    {
        $payload = $request->getContent();

        if (! $verifier->isValid($payload, $request->header('Stripe-Signature'), config('services.stripe.webhook_secret'))) {
            return response()->json(['message' => 'Invalid signature'], 400);
        }

        $event = json_decode($payload, true);
        $id = $event['id'] ?? null;
        $type = $event['type'] ?? null;

        if (! $id || ! $type) {
            return response()->json(['message' => 'Invalid event'], 400);
        }

        // Each event is handled once: a second delivery finds its id already stored
        try {
            DB::table('stripe_events')->insert([
                'event_id'   => $id,
                'type'       => $type,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (QueryException $e) {
            return response()->json(['message' => 'Already handled']);
        }

        try {
            $this->dispatch($type, $event['data']['object'] ?? [], $checkout);
        } catch (Throwable $e) {
            report($e);

            // Forgotten, so Stripe's retry is handled again
            DB::table('stripe_events')->where('event_id', $id)->delete();

            return response()->json(['message' => 'Failed'], 500);
        }

        return response()->json(['message' => 'Handled']);
    }

    private function dispatch(string $type, array $object, StripeCheckout $checkout): void
    {
        match ($type) {
            'checkout.session.completed', 'checkout.session.async_payment_succeeded' => $this->paid($object, $checkout),
            'checkout.session.expired', 'checkout.session.async_payment_failed' => $this->unpaid($object),
            'refund.updated', 'refund.created' => $this->refundChanged($object),
            'charge.dispute.created' => $this->dispute($object),
            default => null,
        };
    }

    private function paid(array $session, StripeCheckout $checkout): void
    {
        $payment = Payment::where('gateway_ref', $session['id'] ?? '')->where('type', 'payment')->first();

        if (! $payment || $payment->status === 'paid') {
            return;
        }

        // Stripe is asked again, so the event itself is never trusted for the amount or state
        $checkout->settle($payment);

        $booking = $payment->booking()->first();

        // Paid after the booking was cancelled or expired: the money is kept until the admin decides
        if ($booking && $booking->status !== 'paid' && $payment->fresh()->status === 'paid') {
            $this->tellAdmins(
                'late_payment',
                'Payment received for a booking that is not active',
                "#{$booking->id} - {$payment->amount} JOD ({$booking->status})"
            );
        }
    }

    private function unpaid(array $session): void
    {
        if (($session['payment_status'] ?? null) === 'paid') {
            return;
        }

        Payment::where('gateway_ref', $session['id'] ?? '')
            ->where('type', 'payment')
            ->where('status', 'pending')
            ->update(['status' => 'failed']);
    }

    private function refundChanged(array $stripeRefund): void
    {
        $refundId = $stripeRefund['id'] ?? null;
        $status = $stripeRefund['status'] ?? null;

        if (! $refundId) {
            return;
        }

        $row = Payment::where('type', 'refund')
            ->where(fn ($q) => $q->where('gateway_ref', $refundId)
                ->orWhere('id', $stripeRefund['metadata']['payment_id'] ?? 0))
            ->first();

        // A refund made by hand from the Stripe dashboard: recorded so the totals stay right
        if (! $row) {
            $this->recordManualRefund($stripeRefund);

            return;
        }

        if (in_array($status, ['failed', 'canceled'], true) && $row->status !== 'failed') {
            $row->update([
                'status'       => 'failed',
                'gateway_ref'  => $refundId,
                'gateway_data' => ($row->gateway_data ?? []) + ['error' => 'refund_' . $status],
            ]);

            $this->tellAdmins('refund_failed', 'Refund failed', "#{$row->booking_id} - {$row->amount} JOD (refund_{$status})");

            return;
        }

        if ($status === 'succeeded' && $row->status !== 'refunded') {
            $row->update(['status' => 'refunded', 'gateway_ref' => $refundId]);
        }
    }

    private function recordManualRefund(array $stripeRefund): void
    {
        if (($stripeRefund['status'] ?? null) !== 'succeeded' || empty($stripeRefund['payment_intent'])) {
            return;
        }

        $original = Payment::where('type', 'payment')
            ->where('status', 'paid')
            ->where('gateway_data->payment_intent', $stripeRefund['payment_intent'])
            ->first();

        if (! $original) {
            return;
        }

        $amount = round(($stripeRefund['amount'] ?? 0) / 100 / StripeCheckout::USD_PER_JOD, 3);

        if ($amount <= 0) {
            return;
        }

        Payment::create([
            'booking_id'   => $original->booking_id,
            'refund_of_id' => $original->id,
            'amount'       => $amount,
            'type'         => 'refund',
            'status'       => 'refunded',
            'gateway_ref'  => $stripeRefund['id'],
            'gateway_data' => ['source' => 'stripe_dashboard'],
        ]);
    }

    private function dispute(array $dispute): void
    {
        $amount = number_format(($dispute['amount'] ?? 0) / 100, 2);

        $this->tellAdmins(
            'dispute_created',
            'A customer disputed a payment',
            "{$amount} USD - " . ($dispute['reason'] ?? 'unknown') . ' - ' . ($dispute['id'] ?? '')
        );
    }

    private function tellAdmins(string $type, string $title, string $body): void
    {
        foreach (User::where('role', 'admin')->where('status', 'active')->pluck('id') as $adminId) {
            Notification::create([
                'user_id' => $adminId,
                'type'    => $type,
                'title'   => $title,
                'body'    => $body,
                'link'    => '/admin/payments',
            ]);
        }
    }
}
