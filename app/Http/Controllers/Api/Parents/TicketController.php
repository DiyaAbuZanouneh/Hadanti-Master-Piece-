<?php

namespace App\Http\Controllers\Api\Parents;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TicketController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tickets = $request->user()->tickets()
            ->with('booking:id,start_date,nursery_id', 'booking.nursery:id,name')
            ->latest()
            ->get(['id', 'booking_id', 'type', 'category', 'description', 'status', 'admin_note', 'created_at']);

        return response()->json(['tickets' => $tickets]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kind'        => ['required', 'in:complaint,cancellation'],
            'booking_id'  => ['required_if:kind,cancellation', 'nullable', 'integer'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $user = $request->user();
        $cancellation = $data['kind'] === 'cancellation';

        return DB::transaction(function () use ($user, $data, $cancellation) {
            // Another parent's booking gives 404; the lock stops two identical requests
            $booking = empty($data['booking_id'])
                ? null
                : $user->bookings()->lockForUpdate()->findOrFail($data['booking_id']);

            if ($cancellation) {
                if (! in_array($booking->status, ['pending', 'accepted', 'paid'], true)) {
                    return $this->refuse('not_cancellable', 'This booking cannot be cancelled');
                }

                $open = Ticket::where('booking_id', $booking->id)
                    ->where('category', 'cancellation')
                    ->where('status', '!=', 'closed')
                    ->exists();

                if ($open) {
                    return $this->refuse('already_requested', 'A cancellation request is already open');
                }
            }

            // The admin finds cancellation requests by their category
            $user->tickets()->create([
                'booking_id'  => $booking?->id,
                'nursery_id'  => $booking?->nursery_id,
                'type'        => $cancellation ? 'inquiry' : 'complaint',
                'category'    => $cancellation ? 'cancellation' : null,
                'description' => $data['description'],
                'status'      => 'open',
            ]);

            return response()->json(['message' => 'Request sent'], 201);
        });
    }

    public function withdraw(Request $request, int $ticket): JsonResponse
    {
        // Another user's ticket gives 404
        $record = $request->user()->tickets()->findOrFail($ticket);

        if (! $record->withdraw($request->user())) {
            return $this->refuse('not_withdrawable', 'This ticket cannot be withdrawn');
        }

        return response()->json(['message' => 'Ticket withdrawn']);
    }

    private function refuse(string $code, string $message): JsonResponse
    {
        return response()->json(['message' => $message, 'code' => $code], 409);
    }
}