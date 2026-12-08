<?php

namespace App\Http\Controllers\Api\Parents;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Notification;
use App\Models\Nursery;
use App\Models\Payment;
use App\Observers\AdminNotificationObserver;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class PaymentController extends Controller
{
    // The dinar is pegged to the dollar
    private const USD_PER_JOD = 1.41044;

    public function checkout(Request $request, int $booking): JsonResponse
    {
        $record = $request->user()->bookings()->with('nursery:id,name')->findOrFail($booking);

        if ($record->status !== 'accepted' || $record->end_date->toDateString() < today('Asia/Amman')->toDateString()) {
            return $this->refuse('not_payable', 'This booking cannot be paid');
        }

        // Older attempts: settle one that was paid, close the rest, so nobody pays twice
        $attempts = $record->payments()->where('status', 'pending')->where('gateway_ref', 'like', 'cs_%')->get();

        foreach ($attempts as $attempt) {
            if ($this->settle($attempt)) {
                return $this->refuse('already_paid', 'This booking is already paid');
            }

            $this->stripe()->post("checkout/sessions/{$attempt->gateway_ref}/expire");
            $attempt->update(['status' => 'failed']);
        }

        // Checked after the older attempts, so money already taken is still recorded
        if (! Nursery::bookable()->whereKey($record->nursery_id)->exists()) {
            return $this->refuse('nursery_unavailable', 'This nursery cannot take payments now');
        }


        // The Stripe account does not take JOD: charge the same value in US cents
        $cents = (int) round((float) $record->price * self::USD_PER_JOD * 100);


        $session = $this->stripe()->post('checkout/sessions', [
            'mode'       => 'payment',
            'line_items' => [[
                'quantity'   => 1,
                'price_data' => [
                    'currency'     => 'usd',
                    'unit_amount'  => $cents,
                    'product_data' => ['name' => "Booking #{$record->id} - {$record->nursery->name} ({$record->price} JOD)"],
                ],
            ]],
            'client_reference_id' => $record->id,
            'customer_email'      => $request->user()->email,
            'success_url'         => url('/parent/bookings') . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url'          => url('/parent/bookings'),
        ])->throw()->json();

        $record->payments()->create([
            'amount'      => $record->price,
            'type'        => 'payment',
            'gateway_ref' => $session['id'],
            'status'      => 'pending',
            'created_by'  => $request->user()->id,
        ]);

        return response()->json(['url' => $session['url']]);
    }

    // Called when Stripe sends the parent back; Stripe is asked, the browser is not trusted
    public function confirm(Request $request): JsonResponse
    {
        $data = $request->validate(['session_id' => ['required', 'string', 'max:150']]);

        $payment = Payment::where('gateway_ref', $data['session_id'])
            ->whereHas('booking', fn ($query) => $query->where('parent_id', $request->user()->id))
            ->firstOrFail();

        return response()->json(['paid' => $this->settle($payment)]);
    }

    private function settle(Payment $payment): bool
    {
        $session = $this->stripe()->get("checkout/sessions/{$payment->gateway_ref}")->throw()->json();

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
                'gateway_data' => ['payment_intent' => $session['payment_intent'] ?? null],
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

    private function stripe(): PendingRequest
    {
        return Http::baseUrl('https://api.stripe.com/v1')
            ->withToken(config('services.stripe.secret'))
            ->asForm()
            ->timeout(20);
    }

    private function refuse(string $code, string $message): JsonResponse
    {
        return response()->json(['message' => $message, 'code' => $code], 409);
    }
}
