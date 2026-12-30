<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Child;
use App\Models\Classroom;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;


class ClassController extends Controller
{
    public function today(Request $request): JsonResponse
    {
        $classroom = $request->user()->teacher?->classroom;
        $date = today('Asia/Amman')->toDateString();
        $nursery = $request->user()->teacher?->nursery?->name;

        if (! $classroom) {
            return response()->json(['nursery' => $nursery, 'classroom' => null, 'children' => [], 'date' => $date]);
        }

        $attendance = $classroom->attendances()->whereDate('date', $date)->get()->keyBy('child_id');

        $children = $this->bookingsToday($classroom)
            ->map(function ($booking) use ($attendance) {
                $record = $attendance->get($booking->child_id);

                return $booking->child->setAttribute(
                    'attendance',
                    $record?->only('check_in', 'check_out')
                );
            })
            ->sortBy('name')
            ->values();

        return response()->json([
            'nursery'   => $nursery,
            'classroom' => $classroom->only('id', 'name'),
            'children'  => $children,
            'date'      => $date,
        ]);
    }

    public function checkIn(Request $request, Child $child): JsonResponse
    {
        $classroom = $request->user()->teacher?->classroom;
        $booking = $classroom ? $this->bookingsToday($classroom)->firstWhere('child_id', $child->id) : null;

        // Only a child who belongs to this class today
        abort_unless($booking, 404);

        // A second press keeps the first arrival time
        Attendance::firstOrCreate(
            ['child_id' => $child->id, 'date' => today('Asia/Amman')->toDateString()],
            [
                'classroom_id' => $classroom->id,
                'booking_id'   => $booking->id,
                'check_in'     => now('Asia/Amman')->format('H:i:s'),
                'recorded_by'  => $request->user()->id,
            ]
        );

        return $this->today($request);
    }

    public function checkOut(Request $request, Child $child): JsonResponse
    {
        $record = $this->record($request, $child);

        if (! $record->check_out) {
            $record->update(['check_out' => now('Asia/Amman')->format('H:i:s')]);
        }

        return $this->today($request);
    }

    // Takes back the last press: the departure first, then the arrival
    public function undo(Request $request, Child $child): JsonResponse
    {
        $record = $this->record($request, $child);

        if ($record->check_out) {
            $record->update(['check_out' => null]);
        } else {
            $record->delete();
        }

        return $this->today($request);
    }


    public function alert(Request $request, Child $child): JsonResponse
    {
        // 404 unless the child was checked in to this class today
        $this->record($request, $child);

        $data = $request->validate([
            'kind'    => ['required', 'in:fever,fall,other'],
            'details' => ['required_if:kind,other', 'nullable', 'string', 'max:500'],
        ]);

        $titles = ['fever' => 'Fever', 'fall' => 'Fall', 'other' => 'Health alert'];

        DB::transaction(function () use ($request, $child, $data, $titles) {
            $child->reportExceptions()->create([
                'teacher_id' => $request->user()->teacher->id,
                'date'       => today('Asia/Amman')->toDateString(),
                'type'       => 'health',
                'value'      => $data['kind'],
                'text'       => $data['details'] ?? null,
            ]);

            Notification::create([
                'user_id' => $child->parent_id,
                'type'    => 'child_alert',
                'title'   => $titles[$data['kind']],
                'body'    => implode(' - ', array_filter([$child->name, $data['details'] ?? null])),
            ]);
        });

        return response()->json(['message' => 'Alert sent'], 201);
    }

    private function record(Request $request, Child $child): Attendance
    {
        $classroom = $request->user()->teacher?->classroom;

        abort_unless($classroom, 404);

        return $classroom->attendances()
            ->where('child_id', $child->id)
            ->whereDate('date', today('Asia/Amman')->toDateString())
            ->firstOrFail();
    }

    // Paid bookings placed in this classroom that cover today, one per child
    private function bookingsToday(Classroom $classroom): Collection
    {
        $today = today('Asia/Amman');
        $day = strtolower($today->format('D'));

        return $classroom->bookings()
            ->where('status', 'paid')
            ->whereDate('start_date', '<=', $today->toDateString())
            ->whereDate('end_date', '>=', $today->toDateString())
            ->with('child:id,name,birth_date,gender,notes')
            ->get()
            ->filter(fn ($booking) => ! $booking->days_of_week
                || in_array($day, explode(',', $booking->days_of_week), true))
            ->unique('child_id')
            ->values();
    }
}