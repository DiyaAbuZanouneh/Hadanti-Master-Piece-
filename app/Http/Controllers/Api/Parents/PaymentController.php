<?php

namespace App\Http\Controllers\Api\Parents;

use App\Http\Controllers\Controller;
use App\Models\CommissionSetting;
use App\Models\Nursery;
use App\Models\Payment;
use App\Services\StripeCheckout;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    // The dinar is pegged to the dollar
    private const USD_PER_JOD = 1.41044;

    public function __construct(private StripeCheckout $stripe)
    {
    }

    public function checkout(Request $request, int $booking): JsonResponse
    {
        $record = $request->user()->bookings()->with('nursery:id,name')->findOrFail($booking);

        if ($record->status !== 'accepted') {
            return $this->refuse('not_payable', 'This booking cannot be paid');
        }

        // Older attempts: settle one that was paid, close the rest, so nobody pays twice
        if ($this->stripe->closeOpen($record)) {
            return $this->refuse('already_paid', 'This booking is already paid');
        }

        // Both checked after the older attempts, so money already taken is still recorded
        if ($record->paymentDeadline(CommissionSetting::current()->payment_timeout_hours)->isPast()) {
            return $this->refuse('not_payable', 'The time to pay this booking is over');
        }

        if (! Nursery::bookable()->whereKey($record->nursery_id)->exists()) {
            return $this->refuse('nursery_unavailable', 'This nursery cannot take payments now');
        }

        // The Stripe account does not take JOD: charge the same value in US cents
        $cents = (int) round((float) $record->price * self::USD_PER_JOD * 100);

        $session = $this->stripe->client()->post('checkout/sessions', [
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

        return response()->json(['paid' => $this->stripe->settle($payment)]);
    }

    private function refuse(string $code, string $message): JsonResponse
    {
        return response()->json(['message' => $message, 'code' => $code], 409);
    }
}
