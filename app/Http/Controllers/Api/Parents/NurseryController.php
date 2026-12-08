<?php

namespace App\Http\Controllers\Api\Parents;

use App\Http\Controllers\Controller;
use App\Models\Nursery;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

        $query = Nursery::query()
            ->where('status', 'approved')
            ->whereDate('license_expiry', '>=', $today);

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

        // Only public columns: no license or owner data
        $nurseries = $query->orderBy('name')
            ->get([
                'id', 'name', 'region', 'address', 'phone', 'start_time', 'end_time',
                'daily_price', 'monthly_price', 'lat', 'lng',
            ])
            ->each(fn ($nursery) => $nursery->setAttribute('distance_km', $this->distanceKm($user, $nursery)))
            ->sortBy(fn ($nursery) => $nursery->distance_km ?? PHP_INT_MAX)
            ->values();

        return response()->json([
            'nurseries'    => $nurseries,
            'has_location' => $user->work_lat !== null && $user->work_lng !== null,
        ]);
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