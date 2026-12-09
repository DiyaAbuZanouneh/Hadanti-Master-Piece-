<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Throwable;

// Gives money back through Stripe. A refund is first written as "pending" inside the cancelling
// transaction, then sent to Stripe after that transaction has ended, and retried if Stripe cannot be reached
class RefundService
{
    // After this many tries a refund waits for the admin
    public const MAX_ATTEMPTS = 5;

    public function __construct(private StripeCheckout $checkout)
    {
    }

    // Call inside the caller's transaction. Returns the pending refund, or null when there is nothing to refund
    public function record(Booking $booking, float $amount, ?int $userId, ?Payment $original = null): ?Payment
    {
        if ($amount <= 0) {
            return null;
        }

        $original ??= $booking->payments()
            ->where('type', 'payment')
            ->where('status', 'paid')
            ->latest('id')
            ->first();

        return $booking->payments()->create([
            'refund_of_id' => $original?->id,
            'amount'       => $amount,
            'type'         => 'refund',
            'status'       => 'pending',
            'created_by'   => $userId,
        ]);
    }

    // Sends one pending refund to Stripe. Never throws: a problem leaves the row pending or marks it failed
    public function process(Payment $refund): void
    {
        $refund->refresh();

        if ($refund->type !== 'refund' || $refund->status !== 'pending') {
            return;
        }

        $original = $refund->refund_of_id ? Payment::find($refund->refund_of_id) : null;
        $intent = $original?->gateway_data['payment_intent'] ?? null;

        if (! $original || ! $intent) {
            $this->fail($refund, 'no_gateway_payment', 'The refund has no Stripe payment to return money from');

            return;
        }

        try {
            $response = $this->checkout->client()
                // Stripe replays the first answer for a key, so each admin retry gets a key of its own
                ->withHeaders(['Idempotency-Key' => 'refund-' . $refund->id . '-' . ($refund->gateway_data['retries'] ?? 0)])
                ->post('refunds', [
                    'payment_intent'      => $intent,
                    'amount'              => $this->cents($original, (float) $refund->amount),
                    'reason'              => 'requested_by_customer',
                    'metadata[payment_id]' => $refund->id,
                    'metadata[booking_id]' => $refund->booking_id,
                ]);
        } catch (ConnectionException $e) {
            $this->retryLater($refund, 'connection');

            return;
        } catch (Throwable $e) {
            report($e);
            $this->retryLater($refund, 'unexpected');

            return;
        }

        if ($response->serverError()) {
            $this->retryLater($refund, 'stripe_' . $response->status());

            return;
        }

        if ($response->failed()) {
            $error = $response->json('error') ?? [];
            $this->fail($refund, $error['code'] ?? 'stripe_error', $error['message'] ?? 'Stripe refused the refund');

            return;
        }

        $body = $response->json();

        if (in_array($body['status'] ?? null, ['failed', 'canceled'], true)) {
            $this->fail($refund, 'refund_' . $body['status'], 'Stripe could not complete the refund');

            return;
        }

        // A card refund that is still "pending" at Stripe is on its way, and a later event can still fail it
        $refund->update([
            'status'       => 'refunded',
            'gateway_ref'  => $body['id'],
            'gateway_data' => ($refund->gateway_data ?? []) + ['stripe_status' => $body['status'] ?? null],
        ]);
    }

    // The admin asks again for a refund that failed
    public function retry(Payment $refund): bool
    {
        if ($refund->type !== 'refund' || $refund->status !== 'failed') {
            return false;
        }

        $refund->update([
            'status'       => 'pending',
            'gateway_data' => ['attempts' => 0, 'retries' => ($refund->gateway_data['retries'] ?? 0) + 1],
        ]);
        $this->process($refund);

        return true;
    }

    // Stripe takes amounts in US cents: the cents of the original charge, or the same price conversion as the checkout
    public function cents(Payment $original, float $refundAmount): int
    {
        $charged = $original->gateway_data['amount_cents']
            ?? (int) round((float) $original->amount * StripeCheckout::USD_PER_JOD * 100);

        // A full refund equals the charge to the cent
        if (abs($refundAmount - (float) $original->amount) < 0.0005) {
            return (int) $charged;
        }

        return (int) round($charged * $refundAmount / (float) $original->amount);
    }

    private function retryLater(Payment $refund, string $reason): void
    {
        $data = $refund->gateway_data ?? [];
        $attempts = ($data['attempts'] ?? 0) + 1;

        if ($attempts >= self::MAX_ATTEMPTS) {
            $this->fail($refund, $reason, 'Stripe could not be reached after several tries');

            return;
        }

        $refund->update(['gateway_data' => array_merge($data, ['attempts' => $attempts, 'last_error' => $reason])]);
    }

    private function fail(Payment $refund, string $code, string $message): void
    {
        $refund->update([
            'status'       => 'failed',
            'gateway_data' => ($refund->gateway_data ?? []) + ['error' => $code, 'error_message' => $message],
        ]);

        $booking = $refund->booking()->with('nursery:id,name')->first();

        foreach (User::where('role', 'admin')->where('status', 'active')->pluck('id') as $adminId) {
            Notification::create([
                'user_id' => $adminId,
                'type'    => 'refund_failed',
                'title'   => 'Refund failed',
                'body'    => "#{$refund->booking_id} - {$booking?->nursery?->name} - {$refund->amount} JOD ({$code})",
                'link'    => '/admin/payments',
            ]);
        }
    }
}
