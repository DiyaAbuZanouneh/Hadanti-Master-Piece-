<?php

namespace App\Http\Controllers\Api\Site;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'    => ['required', 'string', 'max:100'],
            'email'   => ['required', 'email', 'max:150'],
            'subject' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $message = ContactMessage::create($data + [
            'status'     => 'new',
            'ip_address' => $request->ip(),
        ]);

        // Every active admin sees it in their notifications
        User::where('role', 'admin')->where('status', 'active')->pluck('id')->each(
            fn ($adminId) => Notification::create([
                'user_id' => $adminId,
                'type'    => 'new_contact_message',
                'title'   => 'New contact message',
                'body'    => "#{$message->id} - {$message->name}",
                'link'    => '/admin/contact-messages',
            ])
        );

        return response()->json(['message' => 'Message sent'], 201);
    }
}
