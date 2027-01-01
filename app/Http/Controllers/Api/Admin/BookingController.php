<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {

        $request->validate([
            'status' => ['nullable', 'in:pending,accepted,rejected,paid,cancelled,completed,expired'],
            'type'   => ['nullable', 'in:daily,monthly'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $query = Booking::with('parent:id,name', 'child:id,name', 'nursery:id,name')
            ->when($request->type, fn ($q, $type) => $q->where('type', $type))
            ->when($request->search, function ($q, $search) {
                $match = fn ($related) => $related->where('name', 'like', "%{$search}%");

                $q->where(function ($q) use ($match) {
                    $q->whereHas('child', $match)
                      ->orWhereHas('parent', $match)
                      ->orWhereHas('nursery', $match);
                });
            });

        $tabs = $this->tabCounts($query, 'status');

        $bookings = $query
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(6);


        $counts = Booking::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return response()->json($bookings->toArray() + [
            'counts' => $tabs,
            'summary' => [
                'total'     => (int) $counts->sum(),
                'pending'   => (int) ($counts['pending'] ?? 0),
                'paid'      => (int) ($counts['paid'] ?? 0),
                'cancelled' => (int) ($counts['cancelled'] ?? 0),
            ],
        ]);

    }

    public function show(Booking $booking): JsonResponse
    {
        $booking->load(
            'parent:id,name,email,phone',
            'child:id,name,birth_date',
            'nursery:id,name',
            'classroom:id,name',
            'payments:id,booking_id,amount,type,status,created_at'
        );

        return response()->json($booking);
    }
}