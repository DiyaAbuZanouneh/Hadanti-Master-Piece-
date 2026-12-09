<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Classroom;
use App\Models\Notification;
use App\Models\Nursery;
use App\Services\BookingCancellation;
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
            'suspended'   => $nursery->bookings()
                ->suspended()
                ->with('child:id,name', 'parent:id,name,phone', 'classroom:id,name')
                ->latest('updated_at')
                ->get(),
        ]);
    }

    // Takes a suspended child off the list; the booking history stays
    public function remove(Request $request, Booking $booking): JsonResponse
    {
        abort_unless($booking->nursery_id === $request->user()->nursery?->id, 404);

        if (! Booking::suspended()->whereKey($booking->id)->exists()) {
            return response()->json([
                'message' => 'This child is not suspended',
                'code'    => 'not_suspended',
            ], 409);
        }

        $booking->update(['removed_at' => now()]);

        return response()->json(['message' => 'Child removed']);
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
        $result = DB::transaction(function () use ($booking, $data) {
            $classroom = Classroom::lockForUpdate()->findOrFail($data['classroom_id']);
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);

            if ($booking->status !== 'pending') {
                return $this->notPending();
            }

            if (! $booking->fitsAgeGroup($classroom)) {
                return response()->json([
                    'message' => 'The child age does not fit this classroom',
                    'code'    => 'age_mismatch',
                ], 409);
            }

            if ($booking->isClassroomFull($classroom)) {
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

            return $booking;
        });

        // An error answer goes straight back
        if ($result instanceof JsonResponse) {
            return $result;
        }

        // The parent is told after the locks are released
        $this->notifyParent($result, 'booking_accepted', 'Booking accepted');

        return response()->json([
            'message' => 'Booking accepted',
            'booking' => $result,
        ]);
    }

    // Moves an accepted or paid booking to another classroom of the same nursery; payment and dates stay
    public function move(Request $request, Booking $booking): JsonResponse
    {
        $nursery = $request->user()->nursery;

        abort_unless($booking->nursery_id === $nursery?->id, 404);

        $data = $request->validate([
            'classroom_id' => [
                'required', 'integer',
                Rule::exists('classrooms', 'id')->where('nursery_id', $nursery->id)->whereNull('deleted_at'),
            ],
        ]);

        // The same locks as accepting, so a move cannot take the last seat together with an accept
        $result = DB::transaction(function () use ($booking, $data) {
            $classroom = Classroom::lockForUpdate()->findOrFail($data['classroom_id']);
            $locked = Booking::lockForUpdate()->findOrFail($booking->id);

            if (! in_array($locked->status, ['accepted', 'paid'], true)
                || $locked->end_date->lt(today('Asia/Amman'))) {
                return response()->json([
                    'message' => 'This booking cannot be moved',
                    'code'    => 'not_movable',
                ], 409);
            }

            if ($locked->classroom_id === $classroom->id) {
                return response()->json([
                    'message' => 'The child is already in this classroom',
                    'code'    => 'same_classroom',
                ], 409);
            }

            if (! $locked->fitsAgeGroup($classroom)) {
                return response()->json([
                    'message' => 'The child age does not fit this classroom',
                    'code'    => 'age_mismatch',
                ], 409);
            }

            if ($locked->isClassroomFull($classroom)) {
                return response()->json([
                    'message' => 'The classroom is full',
                    'code'    => 'classroom_full',
                ], 409);
            }

            $locked->update(['classroom_id' => $classroom->id]);

            return ['booking' => $locked, 'classroom' => $classroom];
        });

        if ($result instanceof JsonResponse) {
            return $result;
        }

        $this->notifyParent($result['booking'], 'booking_moved', 'Child moved to another classroom', $result['classroom']->name);

        return response()->json([
            'message' => 'Child moved',
            'booking' => $result['booking'],
        ]);
    }

    public function reject(Request $request, Booking $booking): JsonResponse
    {
        abort_unless($booking->nursery_id === $request->user()->nursery?->id, 404);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        // The status is read under the lock, so a cancel or an accept at the same moment cannot be overwritten
        $booking = DB::transaction(function () use ($booking, $data) {
            $locked = Booking::lockForUpdate()->findOrFail($booking->id);

            if ($locked->status !== 'pending') {
                return null;
            }

            $locked->update([
                'status'        => 'rejected',
                'reject_reason' => $data['reason'],
                'classroom_id'  => null,
            ]);

            return $locked;
        });

        if (! $booking) {
            return $this->notPending();
        }

        $this->notifyParent($booking, 'booking_rejected', 'Booking rejected', $data['reason']);

        return response()->json([
            'message' => 'Booking rejected',
            'booking' => $booking,
        ]);
    }


    // The nursery cancels a booking it accepted: the parent gets back what was not used
    public function cancel(Request $request, Booking $booking, BookingCancellation $cancellation): JsonResponse
    {
        abort_unless($booking->nursery_id === $request->user()->nursery?->id, 404);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $result = $cancellation->byNursery($booking, $data['reason'], $request->user()->id);

        if (isset($result['error'])) {
            return response()->json([
                'message' => 'This booking cannot be cancelled now',
                'code'    => $result['error'],
            ], $result['error'] === 'payment_unavailable' ? 503 : 409);
        }

        return response()->json([
            'message' => 'Booking cancelled',
            'refund'  => $result['refund'],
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

    private function notPending(): JsonResponse
    {
        return response()->json([
            'message' => 'Only pending bookings can be answered',
            'code'    => 'not_pending',
        ], 409);
    }
}