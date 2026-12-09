<?php

namespace App\Http\Controllers\Api\Parents;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, int $booking): JsonResponse
    {
        // Another parent's booking gives 404
        $record = $request->user()->bookings()->findOrFail($booking);

        $data = $request->validate([
            'stars'   => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($record->status !== 'completed') {
            return response()->json([
                'message' => 'Only a completed booking can be reviewed',
                'code'    => 'not_completed',
            ], 409);
        }

        if ($record->review()->exists()) {
            return response()->json([
                'message' => 'This booking is already reviewed',
                'code'    => 'already_reviewed',
            ], 409);
        }

        Review::create($data + [
            'booking_id' => $record->id,
            'parent_id'  => $request->user()->id,
            'nursery_id' => $record->nursery_id,
        ]);

        return response()->json(['message' => 'Review saved'], 201);
    }

    // The owner's reply stays; a review the admin hid cannot be edited back into view
    public function update(Request $request, int $review): JsonResponse
    {
        $record = $request->user()->reviews()->findOrFail($review);

        $data = $request->validate([
            'stars'   => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($record->is_hidden) {
            return response()->json([
                'message' => 'The admin hid this review',
                'code'    => 'review_hidden',
            ], 409);
        }

        $record->fill($data);

        // Saving without a change is not an edit, so the owner sees no mark
        if ($record->isDirty(['stars', 'comment'])) {
            $record->edited_at = now();
        }

        $record->save();

        return response()->json(['message' => 'Review updated']);
    }

    // The booking can be reviewed again afterwards
    public function destroy(Request $request, int $review): JsonResponse
    {
        $request->user()->reviews()->findOrFail($review)->delete();

        return response()->json(['message' => 'Review deleted']);
    }
}