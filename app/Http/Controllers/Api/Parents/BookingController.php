<?php

namespace App\Http\Controllers\Api\Parents;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\CancellationPolicy;
use App\Models\CommissionSetting;
use App\Models\Nursery;
use App\Services\BookingCancellation;
use App\Services\RefundEstimator;
use App\Services\Subscriptions;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $bookings = $request->user()->bookings()
            ->with(['child:id,name', 'nursery:id,name', 'review:id,booking_id,stars,comment,reply,is_hidden', 'payments:id,booking_id,amount,type,status'])
            ->latest()
            ->get()
            ->makeHidden('commission_rate');

        $hours = CommissionSetting::current()->payment_timeout_hours;

        $bookings->where('status', 'accepted')->each(
            fn (Booking $booking) => $booking->setAttribute('pay_before', $booking->paymentDeadline($hours))
        );

        // What a cancellation today would return, for the bookings that are already paid
        $policy = CancellationPolicy::current();
        $today = now('Asia/Amman');

        $bookings->where('status', 'paid')->each(function (Booking $booking) use ($policy, $today) {
            $booking->setAttribute('refund_estimate', app(RefundEstimator::class)->estimate($booking, $policy, $today));
        });

        $bookings->each->makeHidden('payments');

        $suspended = $request->user()->bookings()->suspended()->pluck('bookings.id');

        $bookings->whereIn('id', $suspended)->each(
            fn (Booking $booking) => $booking->setAttribute('is_suspended', true)
        );

        return response()->json(['bookings' => $bookings]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'child_id'   => ['required', 'integer'],
            'nursery_id' => ['required', 'integer'],
            'date'       => ['required', 'date_format:Y-m-d', 'after_or_equal:' . today('Asia/Amman')->toDateString()],
            'type'       => ['sometimes', 'in:daily,monthly'],
            'days'       => ['required_if:type,monthly', 'array', 'min:1'],
            'days.*'     => ['distinct', 'in:sun,mon,tue,wed,thu,fri,sat'],
        ]);

        $user = $request->user();
        $child = $user->children()->findOrFail($data['child_id']);

        $monthly = ($data['type'] ?? 'daily') === 'monthly';
        $start = Carbon::parse($data['date']);
        $end = $monthly ? $start->copy()->addMonthNoOverflow()->subDay() : $start->copy();

        $nursery = Nursery::bookable($end->toDateString())->find($data['nursery_id']);

        $price = $monthly ? $nursery?->monthly_price : $nursery?->daily_price;

        if (! $price) {
            return $this->refuse('nursery_unavailable', 'This nursery cannot be booked for that period');
        }

        $months = (int) $child->birth_date->diffInMonths($start);

        $fits = $nursery->classrooms()
            ->whereHas('ageGroup', fn ($group) => $group
                ->where('min_months', '<=', $months)
                ->where('max_months', '>=', $months))
            ->exists();

        if (! $fits) {
            return $this->refuse('age_mismatch', 'No classroom fits the child age');
        }

        $booking = new Booking([
            'child_id'     => $child->id,
            'nursery_id'   => $nursery->id,
            'type'         => $monthly ? 'monthly' : 'daily',
            'start_date'   => $start->toDateString(),
            'end_date'     => $end->toDateString(),
            'days_of_week' => $monthly ? implode(',', $data['days']) : null,
            'price'        => $price,
            'status'       => 'pending',
        ]);

        return DB::transaction(function () use ($user, $child, $booking) {
            // Locks the child, so a double click cannot create two bookings
            $user->children()->whereKey($child->id)->lockForUpdate()->first();

            if ($booking->childIsBusy()) {
                return $this->refuse('already_booked', 'The child already has a booking on one of these days');
            }

            // Price and commission are copied, so later changes do not affect this booking
            $booking->commission_rate = CommissionSetting::current()->default_rate;
            $user->bookings()->save($booking);

            return response()->json(['message' => 'Booking request sent', 'booking_id' => $booking->id], 201);
        });
    }

    // A suspended child comes back: a new month from today, to be paid the same day
    public function resume(Request $request, int $booking, Subscriptions $subscriptions): JsonResponse
    {
        return DB::transaction(function () use ($request, $booking, $subscriptions) {
            $record = $request->user()->bookings()->suspended()->lockForUpdate()->find($booking);

            if (! $record) {
                return $this->refuse('not_suspended', 'This subscription is not suspended');
            }

            $start = Carbon::parse(today('Asia/Amman')->toDateString());

            $record->start_date = $start;
            $record->end_date = $start->copy()->addMonthNoOverflow()->subDay();

            $blocker = $subscriptions->reserve($record);

            if ($blocker) {
                return $this->refuse($blocker, 'This subscription cannot be resumed now');
            }

            return response()->json(['message' => 'Subscription resumed, waiting for payment']);
        });
    }

    // Before anything is paid, the parent cancels alone; a paid booking goes through a request to the admin
    public function cancel(Request $request, int $booking, BookingCancellation $cancellation): JsonResponse
    {
        // Another parent's booking gives 404
        $record = $request->user()->bookings()->findOrFail($booking);

        $error = $cancellation->byParent($record);

        if ($error) {
            return $this->refuse($error, 'This booking cannot be cancelled now', $error === 'payment_unavailable' ? 503 : 409);
        }

        return response()->json(['message' => 'Booking cancelled']);
    }

    private function refuse(string $code, string $message, int $status = 409): JsonResponse
    {
        return response()->json(['message' => $message, 'code' => $code], $status);
    }
}