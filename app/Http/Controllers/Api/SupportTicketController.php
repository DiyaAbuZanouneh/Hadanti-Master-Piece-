<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// The owner's and the teacher's line to the admin: one controller, since the code is the same
class SupportTicketController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'tickets' => $request->user()->tickets()
                ->latest('id')
                ->get(['id', 'type', 'description', 'status', 'admin_note', 'created_at']),
        ]);
    }

    public function withdraw(Request $request, int $ticket): JsonResponse
    {
        $record = $request->user()->tickets()->findOrFail($ticket);

        if (! $record->withdraw($request->user())) {
            return response()->json(['message' => 'This ticket cannot be withdrawn', 'code' => 'not_withdrawable'], 409);
        }

        return response()->json(['message' => 'Ticket withdrawn']);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type'        => ['required', 'in:complaint,inquiry,suggestion'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $user = $request->user();

        // The admin sees which nursery the message comes from
        $nurseryId = $user->role === 'owner' ? $user->nursery?->id : $user->teacher?->nursery_id;

        $user->tickets()->create([
            'nursery_id'  => $nurseryId,
            'type'        => $data['type'],
            'description' => $data['description'],
            'status'      => 'open',
        ]);

        return response()->json(['message' => 'Message sent'], 201);
    }
}
