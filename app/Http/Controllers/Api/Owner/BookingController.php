<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Classroom;
use App\Models\Notification;
use App\Models\Nursery;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', 'in:pending,accepted,rejected,paid,cancelled,completed,expired'],
        ]);

        $nursery = $request->user()->nursery;

        if (! $nursery) {
            return response()->json(['has_nursery' => false]);
        }

        return response()->json([
            'has_nursery' => true,
            'bookings'    => $nursery->bookings()
                ->with('child:id,name,birth_date,notes', 'parent:id,name,phone', 'classroom:id,name')
                ->when($request->status, fn ($q, $status) => $q->where('status', $status))
                ->latest()
                ->paginate(10),
            'classrooms'  => $nursery->classrooms()->orderBy('name')->get(['id', 'name', 'capacity']),
        ]);
    }

    public function accept(Request $request, Booking $booking): JsonResponse
    {
        $nursery = $request->user()->nursery;

        // An owner only touches the bookings of their own nursery
        abort_unless($booking->nursery_id === $nursery?->id, 404);

        $data = $request->validate([
            'classroom_id' => [
                'required', 'integer',
                    Rule::exists('classrooms', 'id')->where('nursery_id', $nursery->id)->whereNull('deleted_at'),
            ],
        ]);

        // A suspended or unlicensed nursery may still reject, but not accept
        if (! Nursery::bookable()->whereKey($nursery->id)->exists()) {
            return response()->json([
                'message' => 'Your nursery cannot accept bookings now',
                'code'    => 'nursery_inactive',
            ], 409);
        }

        // Locks stop two accepts from taking the same last seat
        return DB::transaction(function () use ($booking, $data) {
            $classroom = Classroom::lockForUpdate()->findOrFail($data['classroom_id']);
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);

            if ($booking->status !== 'pending') {
                return $this->notPending();
            }

            if (! $this->fitsAgeGroup($classroom, $booking)) {
                return response()->json([
                    'message' => 'The child age does not fit this classroom',
                    'code'    => 'age_mismatch',
                ], 409);
            }

            if ($this->isFull($classroom, $booking)) {
                return response()->json([
                    'message' => 'The classroom is full',
                    'code'    => 'classroom_full',
                ], 409);
            }

            $booking->update([
                'status'       => 'accepted',
                'classroom_id' => $classroom->id,
                'accepted_at'  => now(),
            ]);
            
$this->notifyParent($booking, 'booking_accepted', 'Booking accepted');


            return response()->json([
                'message' => 'Booking accepted',
                'booking' => $booking,
            ]);
        });
    }

    public function reject(Request $request, Booking $booking): JsonResponse
    {
        abort_unless($booking->nursery_id === $request->user()->nursery?->id, 404);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        if ($booking->status !== 'pending') {
            return $this->notPending();
        }

        $booking->update([
            'status'        => 'rejected',
            'reject_reason' => $data['reason'],
            'classroom_id'  => null,
        ]);

        $this->notifyParent($booking, 'booking_rejected', 'Booking rejected', $data['reason']);


        return response()->json([
            'message' => 'Booking rejected',
            'booking' => $booking,
        ]);
    }


    private function notifyParent(Booking $booking, string $type, string $title, ?string $reason = null): void
    {
        Notification::create([
            'user_id' => $booking->parent_id,
            'type'    => $type,
            'title'   => $title,
            'body'    => implode(' - ', array_filter(["#{$booking->id}", $booking->nursery->name, $reason])),
            'link'    => '/parent/bookings',
        ]);
    }

    private function fitsAgeGroup(Classroom $classroom, Booking $booking): bool
    {
        $months = (int) $booking->child->birth_date->diffInMonths($booking->start_date);
        $group = $classroom->ageGroup;

        return $months >= $group->min_months && $months <= $group->max_months;
    }

    private function notPending(): JsonResponse
    {
        return response()->json([
            'message' => 'Only pending bookings can be answered',
            'code'    => 'not_pending',
        ], 409);
    }

    // Full means some day of this booking already has as many children as seats
    private function isFull(Classroom $classroom, Booking $booking): bool
    {
        $others = $classroom->bookings()
            ->whereIn('status', ['accepted', 'paid'])
            ->whereKeyNot($booking->id)
            ->whereDate('start_date', '<=', $booking->end_date)
            ->whereDate('end_date', '>=', $booking->start_date)
            ->get();

        foreach (CarbonPeriod::create($booking->start_date, $booking->end_date) as $date) {
            if (! $this->covers($booking, $date)) {
                continue;
            }

            if ($others->filter(fn ($other) => $this->covers($other, $date))->count() >= $classroom->capacity) {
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
}