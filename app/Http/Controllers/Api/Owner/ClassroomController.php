<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Models\AgeGroup;
use App\Models\Classroom;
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

        $classroom->update($request->validate($this->rules($classroom)));

        return response()->json([
            'message'   => 'Classroom updated',
            'classroom' => $classroom,
        ]);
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