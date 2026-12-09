<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Models\AgeGroup;
use App\Models\Classroom;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ClassroomController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $nursery = $request->user()->nursery;

        return response()->json([
            'has_nursery' => (bool) $nursery,
            'classrooms'  => $nursery
                ? $nursery->classrooms()
                    ->with('ageGroup:id,name', 'teacher:id,user_id,classroom_id', 'teacher.user:id,name')
                    ->orderBy('name')
                    ->get()
                    // The page uses these to lock the age group and warn about the capacity
                    ->each(function ($classroom) {
                        $bookings = $this->activeBookings($classroom);
                        $classroom->active_bookings = $bookings->count();
                        $classroom->max_booked = $this->peak($bookings);
                    })
                : [],
            'age_groups'  => AgeGroup::where('is_active', true)
                ->orderBy('min_months')
                ->get(['id', 'name', 'min_months', 'max_months']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $nursery = $request->user()->nursery;

        if (! $nursery) {
            return response()->json(['message' => 'Register your nursery first'], 409);
        }

        $classroom = $nursery->classrooms()->create($request->validate($this->rules()));

        return response()->json([
            'message'   => 'Classroom created',
            'classroom' => $classroom,
        ], 201);
    }

    public function update(Request $request, Classroom $classroom): JsonResponse
    {
        // An owner only touches the classrooms of their own nursery
        abort_unless($classroom->nursery_id === $request->user()->nursery?->id, 404);

        $data = $request->validate($this->rules($classroom));

        // Same lock as accepting a booking, so a booking cannot slip in between the check and the save
        return DB::transaction(function () use ($classroom, $data) {
            $classroom = Classroom::lockForUpdate()->findOrFail($classroom->id);
            $bookings = $this->activeBookings($classroom);

            if ((int) $data['age_group_id'] !== $classroom->age_group_id && $bookings->isNotEmpty()) {
                return response()->json([
                    'message' => 'The age group cannot change while children are booked',
                    'code'    => 'has_bookings',
                ], 409);
            }

            $peak = $this->peak($bookings);

            if ((int) $data['capacity'] < $peak) {
                return response()->json([
                    'message' => "{$peak} children are booked on the same day",
                    'code'    => 'capacity_below_booked',
                    'booked'  => $peak,
                ], 409);
            }

            $classroom->update($data);

            return response()->json([
                'message'   => 'Classroom updated',
                'classroom' => $classroom,
            ]);
        });
    }

    // Accepted and paid bookings that have not ended yet
    private function activeBookings(Classroom $classroom)
    {
        return $classroom->bookings()
            ->whereIn('status', ['accepted', 'paid'])
            ->whereDate('end_date', '>=', today('Asia/Amman')->toDateString())
            ->get();
    }

    // The most children booked on one day from today on
    private function peak($bookings): int
    {
        $today = today('Asia/Amman');
        $counts = [];

        foreach ($bookings as $booking) {
            $from = $booking->start_date->greaterThan($today) ? $booking->start_date : $today;

            foreach (CarbonPeriod::create($from, $booking->end_date) as $date) {
                if ($booking->covers($date)) {
                    $key = $date->toDateString();
                    $counts[$key] = ($counts[$key] ?? 0) + 1;
                }
            }
        }

        return $counts ? max($counts) : 0;
    }

    public function destroy(Request $request, Classroom $classroom): JsonResponse
    {
        abort_unless($classroom->nursery_id === $request->user()->nursery?->id, 404);

        return DB::transaction(function () use ($classroom) {
            // Same lock as accepting a booking, so the two cannot overlap
            $classroom = Classroom::lockForUpdate()->findOrFail($classroom->id);

            $hasChildren = $classroom->bookings()
                ->whereIn('status', ['accepted', 'paid'])
                ->whereDate('end_date', '>=', today('Asia/Amman')->toDateString())
                ->exists();

            if ($hasChildren) {
                return response()->json(['message' => 'The classroom still has bookings'], 409);
            }

            $classroom->teacher()->update(['classroom_id' => null]);
            $classroom->delete();

            return response()->json(['message' => 'Classroom deleted']);
        });
    }

    private function rules(?Classroom $classroom = null): array
    {
        return [
            'name'         => ['required', 'string', 'max:100'],
            // Active groups only, but a classroom may keep its current one
            'age_group_id' => [
                'required', 'integer',
                Rule::exists('age_groups', 'id')->where(
                    fn ($q) => $q->where('is_active', true)->orWhere('id', $classroom?->age_group_id)
                ),
            ],
            'capacity'     => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }
}