<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $nursery = $request->user()->nursery;

        if (! $nursery) {
            return response()->json(['has_nursery' => false]);
        }

        // Reviews the admin hid are not shown to the owner
        $visible = $nursery->reviews()->where('is_hidden', false);

        return response()->json([
            'has_nursery' => true,
            'average'     => round((float) (clone $visible)->avg('stars'), 1),
            'reviews'     => $visible->with('parent:id,name')->latest()->paginate(10),
        ]);
    }

    public function reply(Request $request, Review $review): JsonResponse
    {
        abort_unless(
            $review->nursery_id === $request->user()->nursery?->id && ! $review->is_hidden,
            404
        );

        $data = $request->validate([
            'reply' => ['required', 'string', 'max:1000'],
        ]);

        // The condition is part of the update, so a review is replied to only once
        $saved = Review::whereKey($review->id)
            ->whereNull('reply')
            ->update(['reply' => $data['reply'], 'replied_at' => now()]);

        if (! $saved) {
            return response()->json(['message' => 'You already replied to this review'], 409);
        }

        return response()->json([
            'message' => 'Reply saved',
            'review'  => $review->fresh(),
        ]);
    }
}