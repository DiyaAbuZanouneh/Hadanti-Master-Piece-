<?php

namespace App\Http\Controllers\Api\Parents;

use App\Http\Controllers\Controller;
use App\Models\Nursery;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NurseryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'child_id' => ['nullable', 'integer'],
            'region'   => ['nullable', 'string', 'max:100'],
            'from'     => ['nullable', 'date_format:H:i'],
            'to'       => ['nullable', 'date_format:H:i'],
        ]);

        $user = $request->user();
        $today = today('Asia/Amman')->toDateString();

        $query = Nursery::query()->bookable($today)->inServedCity();

        if (! empty($filters['child_id'])) {
            $child = $user->children()->findOrFail($filters['child_id']);
            $months = (int) $child->birth_date->diffInMonths($today);

            $query->whereHas('classrooms.ageGroup', fn ($group) => $group
                ->where('min_months', '<=', $months)
                ->where('max_months', '>=', $months));
        }

        if (! empty($filters['region'])) {
            $query->where('region', 'like', '%' . addcslashes($filters['region'], '%_\\') . '%');
        }

        // The nursery must open before the wanted time and close after it
        if (! empty($filters['from'])) {
            $query->where('start_time', '<=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->where('end_time', '>=', $filters['to']);
        }

        // Reviews the admin hid do not count
        $visible = fn ($reviews) => $reviews->where('is_hidden', false);

        // Only public columns: no license or owner data.
        // select() must come before withCount(), which would otherwise select every column
        $nurseries = $query->orderBy('name')
            ->select([
                'id', 'name', 'region', 'address', 'phone', 'start_time', 'end_time',
                'daily_price', 'monthly_price', 'lat', 'lng', 'logo', 'description',
            ])
            ->with('images:id,nursery_id,path')
            ->withCount(['reviews' => $visible])
            ->withAvg(['reviews' => $visible], 'stars')
            ->get()
            ->each(function ($nursery) use ($user) {
                $nursery->setAttribute('distance_km', $this->distanceKm($user, $nursery));
                // Gallery as a plain list of addresses, oldest first
                $nursery->setAttribute('gallery', $nursery->images->sortBy('id')->pluck('path')->values());
                $nursery->unsetRelation('images');
            })
            ->sortBy(fn ($nursery) => $nursery->distance_km ?? PHP_INT_MAX)
            ->values();

        return response()->json([
            'nurseries'    => $nurseries,
            'has_location' => $user->work_lat !== null && $user->work_lng !== null,
        ]);
    }

    public function teachers(int $nursery): JsonResponse
    {
        $teachers = $this->listed($nursery)->teachers()
            ->where('status', 'active')
            ->whereHas('user', fn ($user) => $user->where('status', 'active'))
            ->whereHas('classroom')
            ->with('user:id,name', 'classroom.ageGroup', 'certificates')
            ->get()
            // Background only: no contact details and no files
            ->map(fn ($teacher) => [
                'name'             => Str::before(trim($teacher->user->name), ' '),
                'classroom'        => $teacher->classroom->name,
                'age_group'        => $teacher->classroom->ageGroup->name,
                'specialization'   => $teacher->specialization,
                'qualification'    => $teacher->qualification,
                'years_experience' => $teacher->years_experience,
                'bio'              => $teacher->bio,
                'certificates'     => $teacher->certificates->map->only(['title', 'issuer']),
            ])
            ->sortBy('classroom')
            ->values();

        return response()->json(['teachers' => $teachers]);
    }

    public function reviews(int $nursery): JsonResponse
    {
        $record = $this->listed($nursery);

        $reviews = $record->reviews()
            ->where('is_hidden', false)
            ->with('parent:id,name')
            ->latest()
            ->latest('id')
            ->paginate(10)
            // First name only: other parents read this
            ->through(fn ($review) => [
                'author'     => Str::before(trim($review->parent->name), ' '),
                'stars'      => $review->stars,
                'comment'    => $review->comment,
                'reply'      => $review->reply,
                'created_at' => $review->created_at,
            ]);

        return response()->json($reviews);
    }

    // Same nurseries the search shows, any other gives 404
    private function listed(int $id): Nursery
    {
        return Nursery::bookable()->findOrFail($id);
    }

    // Straight-line distance between the workplace and the nursery (haversine)
    private function distanceKm(User $user, Nursery $nursery): ?float
    {
        if ($user->work_lat === null || $user->work_lng === null || $nursery->lat === null || $nursery->lng === null) {
            return null;
        }

        $latFrom = deg2rad((float) $user->work_lat);
        $latTo = deg2rad((float) $nursery->lat);
        $latDiff = $latTo - $latFrom;
        $lngDiff = deg2rad((float) $nursery->lng - (float) $user->work_lng);

        $a = sin($latDiff / 2) ** 2 + cos($latFrom) * cos($latTo) * sin($lngDiff / 2) ** 2;

        return round(6371 * 2 * asin(sqrt($a)), 1);
    }
}