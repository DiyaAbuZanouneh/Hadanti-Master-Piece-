<?php

namespace App\Http\Controllers\Api\Site;

use App\Http\Controllers\Controller;
use App\Models\Nursery;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

// A few parent reviews for the home page: first name only, nothing private
class ReviewController extends Controller
{
    public function index(): JsonResponse
    {
        $reviews = Review::query()
            ->where('is_hidden', false)
            ->where('stars', '>=', 3)
            ->whereNotNull('comment')
            ->where('comment', '!=', '')
            ->whereIn('nursery_id', Nursery::query()->bookable()->select('nurseries.id'))
            ->with(['parent:id,name', 'nursery:id,name'])
            ->latest()
            ->limit(12)
            ->get()
            ->map(fn (Review $review) => [
                'id'      => $review->id,
                'stars'   => $review->stars,
                'comment' => Str::limit($review->comment, 220),
                'parent'  => Str::before(trim($review->parent?->name ?? ''), ' '),
                'nursery' => $review->nursery?->name,
                'date'    => $review->created_at?->toDateString(),
            ])
            ->values();

        return response()->json(['reviews' => $reviews]);
    }
}
