<?php

namespace App\Http\Controllers\Api\Parents;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\CommissionSetting;
use App\Models\Nursery;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $bookings = $request->user()->bookings()
            ->with(['child:id,name', 'nursery:id,name', 'review:id,booking_id,stars,comment,reply'])
            ->latest()
            ->get()
            ->makeHidden('commission_rate');

        $hours = CommissionSetting::current()->payment_timeout_hours;

        $bookings->where('status', 'accepted')->each(
            fn (Booking $booking) => $booking->setAttribute('pay_before', $booking->paymentDeadline($hours))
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

            if ($this->overlaps($booking)) {
                return $this->refuse('already_booked', 'The child already has a booking on one of these days');
            }

            // Price and commission are copied, so later changes do not affect this booking
            $booking->commission_rate = CommissionSetting::current()->default_rate;
            $user->bookings()->save($booking);

            return response()->json(['message' => 'Booking request sent'], 201);
        });
    }

    // True when the child already has an active booking on one of the new days
    private function overlaps(Booking $booking): bool
    {
        $others = Booking::where('child_id', $booking->child_id)
            ->whereIn('status', ['pending', 'accepted', 'paid'])
            ->whereDate('start_date', '<=', $booking->end_date)
            ->whereDate('end_date', '>=', $booking->start_date)
            ->get();

        foreach (CarbonPeriod::create($booking->start_date, $booking->end_date) as $date) {
            if ($this->covers($booking, $date) && $others->contains(fn ($other) => $this->covers($other, $date))) {
                return true;
            }
        }

        return false;
    }

    // days_of_week is a MySQL SET such as "sun,mon"; empty means every day in the range
    private function covers(Booking $booking, CarbonInterface $date): bool
    {
        $days = $booking->days_of_week;

        return $date->betweenIncluded($booking->start_date, $booking->end_date)
            && (! $days || in_array(strtolower($date->format('D')), explode(',', $days), true));
    }

    private function refuse(string $code, string $message): JsonResponse
    {
        return response()->json(['message' => $message, 'code' => $code], 409);
    }
}