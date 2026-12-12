<?php

namespace App\Http\Controllers\Api\Site;

use App\Http\Controllers\Controller;
use App\Models\CommissionSetting;
use App\Models\Nursery;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\JsonResponse;

// Public numbers for the home page and the "for nurseries" page
class StatsController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'nurseries'       => Nursery::query()->bookable()->count(),
            'parents'         => User::where('role', 'parent')->where('status', 'active')->count(),
            'reviews'         => Review::where('is_hidden', false)->count(),
            'regions'         => Nursery::query()->bookable()->distinct()->count('region'),
            'rating'          => round((float) Review::where('is_hidden', false)->avg('stars'), 1),
            'commission_rate' => (float) CommissionSetting::current()->default_rate,
        ]);
    }
}
