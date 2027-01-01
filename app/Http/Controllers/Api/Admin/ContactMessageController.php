<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactMessageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', 'in:new,handled'],
        ]);

        $query = ContactMessage::with('handler:id,name');

        $tabs = $this->tabCounts($query, 'status');

        $messages = $query
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->latest('id')
            ->paginate(6);

        return response()->json($messages->toArray() + ['counts' => $tabs]);
    }

    // Marks the message as handled (or back as new) with an optional note
    public function update(Request $request, ContactMessage $contactMessage): JsonResponse
    {
        $data = $request->validate([
            'status'     => ['required', 'in:new,handled'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $handled = $data['status'] === 'handled';

        $contactMessage->update([
            'status'     => $data['status'],
            'admin_note' => $data['admin_note'] ?? null,
            'handled_by' => $handled ? $request->user()->id : null,
            'handled_at' => $handled ? now() : null,
        ]);

        return response()->json([
            'message'         => 'Message updated',
            'contact_message' => $contactMessage->load('handler:id,name'),
        ]);
    }
}
