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
}