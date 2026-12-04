<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;


class Payment extends Model
{
    public const NET_SQL = "(CASE WHEN payments.type = 'payment' THEN payments.amount ELSE -payments.amount END)";
    public const COMMISSION_SQL = self::NET_SQL . " * bookings.commission_rate / 100";
    protected $fillable = [
        'booking_id', 'amount', 'type', 'gateway_ref',
        'status', 'gateway_data', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount'       => 'decimal:3',
            'gateway_data' => 'array',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeSettled(Builder $query): void
    {
        $query->where(function ($q) {
            $q->where(fn ($q) => $q->where('payments.type', 'payment')->where('payments.status', 'paid'))
                ->orWhere(fn ($q) => $q->where('payments.type', 'refund')->where('payments.status', 'refunded'));
        });
    }
}