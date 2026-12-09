<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    protected $fillable = [
        'user_id', 'nursery_id', 'booking_id', 'type', 'category',
        'description', 'status', 'admin_note', 'closed_by', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'closed_at' => 'datetime',
        ];
    }

    // The sender closes a ticket nobody answered yet; the condition is part of the update,
    // so an admin reply at the same moment wins
    public function withdraw(User $user): bool
    {
        return (bool) static::whereKey($this->id)
            ->where('user_id', $user->id)
            ->where('status', 'open')
            ->whereNull('admin_note')
            ->update(['status' => 'closed', 'closed_by' => $user->id, 'closed_at' => now()]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function nursery(): BelongsTo
    {
        return $this->belongsTo(Nursery::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}