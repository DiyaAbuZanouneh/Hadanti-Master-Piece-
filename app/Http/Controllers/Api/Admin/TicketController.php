<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateTicketRequest;
use App\Models\Notification;
use App\Models\Ticket;
use Illuminate\Support\Str;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Mail\TicketReplied;
use Illuminate\Support\Facades\Mail;

class TicketController extends Controller
{
    public function index(Request $request): JsonResponse
    {

        $request->validate([
            'status' => ['nullable', 'in:open,in_progress,closed'],
            'type'   => ['nullable', 'in:complaint,inquiry,suggestion'],
            'search' => ['nullable', 'string', 'max:100'],
            'role'   => ['nullable', 'in:parent,owner,teacher'],
        ]);

        $query = Ticket::with('user:id,name,email,role', 'nursery:id,name')
            ->when($request->role, fn ($q, $role) => $q->whereHas('user', fn ($user) => $user->where('role', $role)))
            ->when($request->type, fn ($q, $type) => $q->where('type', $type))
            ->when($request->search, function ($q, $search) {
                $like = "%{$search}%";

                $q->where(function ($q) use ($like) {
                    $q->where('description', 'like', $like)
                      ->orWhereHas('user', function ($user) use ($like) {
                          $user->where(function ($user) use ($like) {
                              $user->where('name', 'like', $like)
                                   ->orWhere('email', 'like', $like);
                          });
                      });
                });
            });

        $tabs = $this->tabCounts($query, 'status');

        $tickets = $query
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(6);

        return response()->json($tickets->toArray() + ['counts' => $tabs]);
    }

    public function show(Ticket $ticket): JsonResponse
    {
        $ticket->load('user:id,name,email,phone,role', 'nursery:id,name', 'closer:id,name');

        return response()->json($ticket);
    }

    public function update(UpdateTicketRequest $request, Ticket $ticket): JsonResponse
    {

        abort_if(
            $ticket->category === 'cancellation',
            409,
            'Cancellation requests are processed from the cancellation requests page'
        );


        $data = $request->validated();

        if ($data['status'] === 'closed') {
            $closedBy = $ticket->closed_by ?? $request->user()->id;
            $closedAt = $ticket->closed_at ?? now();
        } else {
            $closedBy = null;
            $closedAt = null;
        }

        $ticket->update([
            'status'     => $data['status'],
            'admin_note' => $data['admin_note'] ?? null,
            'closed_by'  => $closedBy,
            'closed_at'  => $closedAt,
        ]);


        $replied = $ticket->wasChanged('admin_note') && filled($ticket->admin_note);
        $closed = $ticket->wasChanged('status') && $ticket->status === 'closed';

        if ($replied || $closed) {
            rescue(fn () => Mail::to($ticket->user)->send(new TicketReplied($ticket)));

            // The sender also sees it under the bell
            $link = ['parent' => '/parent/tickets', 'owner' => '/owner/support', 'teacher' => '/teacher/support'][$ticket->user->role] ?? null;

            if ($link) {
                Notification::create([
                    'user_id' => $ticket->user_id,
                    'type'    => 'ticket_replied',
                    'title'   => 'Reply to your message',
                    'body'    => Str::limit($ticket->admin_note ?? '', 120),
                    'link'    => $link,
                ]);
            }
        }

        return response()->json([
            'message' => 'Ticket updated',
            'ticket'  => $ticket,
        ]);
    }
}
