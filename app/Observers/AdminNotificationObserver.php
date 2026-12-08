<?php

namespace App\Observers;

use App\Models\Booking;
use App\Models\Notification;
use App\Models\Nursery;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AdminNotificationObserver
{
    public function created(Model $model): void
    {

        if ($model instanceof Payment && $model->status === 'pending') {
            return;
        }

        [$type, $title, $body, $link] = match (true) {
            $model instanceof Nursery => [
                'new_nursery', 'New nursery', $model->name, '/admin/nurseries',
            ],
            $model instanceof User => [
                'new_user', 'New user', "{$model->name} ({$model->email})", '/admin/users',
            ],
            $model instanceof Ticket && $model->category === 'cancellation' => [
                'cancellation_request', 'New cancellation request',
                "#{$model->booking_id} - {$model->user?->name}", '/admin/cancellation-requests',
            ],
            $model instanceof Ticket => [
                'new_ticket', 'New ticket',
                "{$model->user?->name}: " . Str::limit($model->description, 100), '/admin/tickets',
            ],
            $model instanceof Booking => [
                'new_booking', 'New booking',
                "#{$model->id} - {$model->parent?->name} - {$model->nursery?->name}", '/admin/bookings',
            ],
            $model instanceof Payment => [
                'new_payment', 'New payment',
                "#{$model->booking_id} - {$model->amount} ({$model->type})", '/admin/payments',
            ],
            $model instanceof Review => [
                'new_review', 'New review',
                "{$model->nursery?->name} - ★ {$model->stars}", '/admin/reviews',
            ],
        };

        $adminIds = User::where('role', 'admin')->where('status', 'active')->pluck('id');

        foreach ($adminIds as $adminId) {
            Notification::create([
                'user_id' => $adminId,
                'type'    => $type,
                'title'   => $title,
                'body'    => $body,
                'link'    => $link,
            ]);
        }
    }
}
