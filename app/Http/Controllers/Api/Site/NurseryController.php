<?php

namespace App\Http\Controllers\Api\Site;

use App\Http\Controllers\Controller;
use App\Models\Nursery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// The nurseries a visitor can browse before signing up: public columns only
class NurseryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'region' => ['nullable', 'string', 'max:100'],
            'q'      => ['nullable', 'string', 'max:100'],
            'sort'   => ['nullable', 'in:name,price,rating'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $today = today('Asia/Amman')->toDateString();

        $query = Nursery::query()->bookable($today);

        if (! empty($filters['region'])) {
            $query->where('region', $filters['region']);
        }

        if (! empty($filters['q'])) {
            $query->where('name', 'like', '%' . addcslashes($filters['q'], '%_\\') . '%');
        }

        // The range is on the monthly price; 0 is a real limit, so empty() is not used
        if (isset($filters['min_price'])) {
            $query->where('monthly_price', '>=', $filters['min_price']);
        }

        if (isset($filters['max_price'])) {
            $query->where('monthly_price', '<=', $filters['max_price']);
        }

        // Reviews the admin hid do not count
        $visible = fn ($reviews) => $reviews->where('is_hidden', false);

        // select() must come before withCount(), which would otherwise select every column
        $query->select(['id', 'name', 'region', 'start_time', 'end_time', 'daily_price', 'monthly_price', 'logo', 'description', 'lat', 'lng'])
            ->with('images:id,nursery_id,path')
            ->withCount(['reviews' => $visible])
            ->withAvg(['reviews' => $visible], 'stars');

        match ($filters['sort'] ?? 'name') {
            'price'  => $query->orderBy('monthly_price'),
            'rating' => $query->orderByDesc('reviews_avg_stars'),
            default  => null,
        };

        $nurseries = $query->orderBy('name')
            ->paginate(9)
            ->through(function ($nursery) {
                // Cover picture only: the full gallery is for signed in parents
                $nursery->setAttribute('cover', $nursery->images->sortBy('id')->first()?->path);
                $nursery->unsetRelation('images');

                return $nursery;
            });

        $regions = Nursery::query()->bookable($today)
            ->whereNotNull('region')
            ->distinct()
            ->orderBy('region')
            ->pluck('region');

        return response()->json([
            'regions'   => $regions,
            'nurseries' => $nurseries,
        ]);
    }

    // One nursery's public page: no phone, gallery or teachers, those are for signed in parents
    public function show(int $nursery): JsonResponse
    {
        // Reviews the admin hid do not count
        $visible = fn ($reviews) => $reviews->where('is_hidden', false);

        $record = Nursery::query()->bookable(today('Asia/Amman')->toDateString())
            ->select(['id', 'name', 'region', 'address', 'start_time', 'end_time', 'daily_price', 'monthly_price', 'logo', 'description', 'lat', 'lng'])
            ->with('images:id,nursery_id,path')
            ->withCount(['reviews' => $visible])
            ->withAvg(['reviews' => $visible], 'stars')
            ->findOrFail($nursery);

        $record->setAttribute('cover', $record->images->sortBy('id')->first()?->path);
        $record->unsetRelation('images');

        return response()->json(['nursery' => $record]);
    }
}
