<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClassController extends Controller
{
    public function today(Request $request): JsonResponse
    {
        $classroom = $request->user()->teacher?->classroom;
        $today = today('Asia/Amman');

        if (! $classroom) {
            return response()->json([
                'classroom' => null,
                'children'  => [],
                'date'      => $today->toDateString(),
            ]);
        }

        $day = strtolower($today->format('D'));

        // Paid bookings placed in this classroom that cover today
        $children = $classroom->bookings()
            ->where('status', 'paid')
            ->whereDate('start_date', '<=', $today->toDateString())
            ->whereDate('end_date', '>=', $today->toDateString())
            ->with('child:id,name,birth_date,gender,notes')
            ->get()
            ->filter(fn ($booking) => ! $booking->days_of_week
                || in_array($day, explode(',', $booking->days_of_week), true))
            ->pluck('child')
            ->unique('id')
            ->sortBy('name')
            ->values();

        return response()->json([
            'classroom' => $classroom->only('id', 'name'),
            'children'  => $children,
            'date'      => $today->toDateString(),
        ]);
    }
}