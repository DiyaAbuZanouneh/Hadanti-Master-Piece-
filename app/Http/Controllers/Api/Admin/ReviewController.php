<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request): JsonResponse
    {

        $request->validate([
            'stars'  => ['nullable', 'integer', 'between:1,5'],
            'hidden' => ['nullable', 'in:0,1'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $query = Review::with('parent:id,name', 'nursery:id,name')
            ->when($request->filled('stars'), fn ($q) => $q->where('stars', $request->stars))
            ->when($request->search, function ($q, $search) {
                $like = "%{$search}%";
                $match = fn ($related) => $related->where('name', 'like', $like);

                $q->where(function ($q) use ($like, $match) {
                    $q->where('comment', 'like', $like)
                      ->orWhereHas('parent', $match)
                      ->orWhereHas('nursery', $match);
                });
            });

        $tabs = $this->tabCounts($query, 'is_hidden');

        $reviews = $query
            ->when($request->filled('hidden'), fn ($q) => $q->where('is_hidden', $request->hidden === '1'))
            ->latest()
            ->paginate(6);

        return response()->json($reviews->toArray() + ['counts' => $tabs]);
    }

    public function updateVisibility(Request $request, Review $review): JsonResponse
    {
        $data = $request->validate([
            'is_hidden' => ['required', 'boolean'],
        ]);

        $review->update(['is_hidden' => $data['is_hidden']]);

        return response()->json([
            'message' => 'Review visibility updated',
            'review'  => $review,
        ]);
    }
}
