<?php

namespace App\Http\Controllers\Api\Parents;

use App\Http\Controllers\Controller;
use App\Models\CommissionSetting;
use App\Models\Nursery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $bookings = $request->user()->bookings()
            ->with(['child:id,name', 'nursery:id,name'])
            ->latest()
            ->get()
            ->makeHidden('commission_rate');

        return response()->json(['bookings' => $bookings]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'child_id'   => ['required', 'integer'],
            'nursery_id' => ['required', 'integer'],
            'date'       => ['required', 'date_format:Y-m-d', 'after_or_equal:' . today('Asia/Amman')->toDateString()],
        ]);

        $user = $request->user();
        $date = $data['date'];
        $child = $user->children()->findOrFail($data['child_id']);

        $nursery = Nursery::where('status', 'approved')
            ->whereDate('license_expiry', '>=', $date)
            ->find($data['nursery_id']);

        if (! $nursery || ! $nursery->daily_price) {
            return $this->refuse('nursery_unavailable', 'This nursery cannot be booked on that day');
        }

        $months = (int) $child->birth_date->diffInMonths($date);

        $fits = $nursery->classrooms()
            ->whereHas('ageGroup', fn ($group) => $group
                ->where('min_months', '<=', $months)
                ->where('max_months', '>=', $months))
            ->exists();

        if (! $fits) {
            return $this->refuse('age_mismatch', 'No classroom fits the child age');
        }

        return DB::transaction(function () use ($user, $child, $nursery, $date) {
            // Locks the child, so a double click cannot create two bookings
            $user->children()->whereKey($child->id)->lockForUpdate()->first();

            $taken = $user->bookings()
                ->where('child_id', $child->id)
                ->whereIn('status', ['pending', 'accepted', 'paid'])
                ->whereDate('start_date', '<=', $date)
                ->whereDate('end_date', '>=', $date)
                ->exists();

            if ($taken) {
                return $this->refuse('already_booked', 'The child already has a booking on that day');
            }

            // Price and commission are copied, so later changes do not affect this booking
            $user->bookings()->create([
                'child_id'        => $child->id,
                'nursery_id'      => $nursery->id,
                'type'            => 'daily',
                'start_date'      => $date,
                'end_date'        => $date,
                'price'           => $nursery->daily_price,
                'commission_rate' => CommissionSetting::current()->default_rate,
                'status'          => 'pending',
            ]);

            return response()->json(['message' => 'Booking request sent'], 201);
        });
    }

    private function refuse(string $code, string $message): JsonResponse
    {
        return response()->json(['message' => $message, 'code' => $code], 409);
    }
}