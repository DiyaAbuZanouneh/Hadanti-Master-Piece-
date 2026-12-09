<?php

namespace App\Http\Controllers\Api\Parents;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Services\CloudImages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChildController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'children' => $request->user()->children()
                ->orderBy('name')
                ->get(['id', 'name', 'birth_date', 'gender', 'notes', 'photo']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        // parent_id comes from the relation, never from the request
        $child = $request->user()->children()->create($this->validated($request));

        return response()->json(['message' => 'Child added', 'child' => $child], 201);
    }

    public function update(Request $request, int $child): JsonResponse
    {
        $data = $this->validated($request);

        return DB::transaction(function () use ($request, $child, $data) {
            // Another parent's child gives 404; the lock keeps a booking from slipping in during the check
            $record = $request->user()->children()->lockForUpdate()->findOrFail($child);

            if ($record->birth_date->toDateString() !== $data['birth_date']) {
                $conflict = $this->birthDateConflict($record, $data['birth_date']);

                if ($conflict) {
                    return response()->json([
                        'message' => 'The new birth date does not fit a booked classroom',
                        'code'    => 'birth_date_conflict',
                        'nursery' => $conflict,
                    ], 409);
                }
            }

            $record->update($data);

            return response()->json(['message' => 'Child updated', 'child' => $record]);
        });
    }

    // Soft delete: the old bookings, attendance and reports keep their child
    public function destroy(Request $request, int $child): JsonResponse
    {
        return DB::transaction(function () use ($request, $child) {
            $record = $request->user()->children()->lockForUpdate()->findOrFail($child);

            if ($this->activeBookings($record)->exists()) {
                return response()->json([
                    'message' => 'The child still has a booking',
                    'code'    => 'has_active_bookings',
                ], 409);
            }

            $photo = $record->photo;
            $record->delete();

            // The picture goes only after the child is gone
            app(CloudImages::class)->delete($photo);

            return response()->json(['message' => 'Child deleted']);
        });
    }

    public function storePhoto(Request $request, int $child, CloudImages $images): JsonResponse
    {
        $record = $request->user()->children()->findOrFail($child);

        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $old = $record->photo;
        $record->update(['photo' => $images->upload($request->file('photo'), 'hadanti/children')]);
        $images->delete($old);

        return response()->json(['message' => 'Photo saved', 'child' => $record]);
    }

    public function destroyPhoto(Request $request, int $child, CloudImages $images): JsonResponse
    {
        $record = $request->user()->children()->findOrFail($child);

        $old = $record->photo;
        $record->update(['photo' => null]);
        $images->delete($old);

        return response()->json(['message' => 'Photo removed', 'child' => $record]);
    }

    // Accepted or paid bookings that have not ended, and pending ones
    private function activeBookings(Child $child)
    {
        return $child->bookings()
            ->whereIn('status', ['pending', 'accepted', 'paid'])
            ->whereDate('end_date', '>=', today('Asia/Amman')->toDateString());
    }

    // The nursery name of the first booking whose classroom no longer fits the new birth date
    private function birthDateConflict(Child $child, string $birthDate): ?string
    {
        $bookings = $this->activeBookings($child)->with('classroom.ageGroup', 'nursery:id,name')->get();

        foreach ($bookings as $booking) {
            $group = $booking->classroom?->ageGroup;

            if (! $group) {
                continue;
            }

            $months = (int) \Illuminate\Support\Carbon::parse($birthDate)->diffInMonths($booking->start_date);

            if ($months < $group->min_months || $months > $group->max_months) {
                return $booking->nursery?->name ?? '-';
            }
        }

        return null;
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name'       => ['required', 'string', 'max:150'],
            'birth_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:' . today('Asia/Amman')->toDateString()],
            'gender'     => ['nullable', 'in:male,female'],
            'notes'      => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
