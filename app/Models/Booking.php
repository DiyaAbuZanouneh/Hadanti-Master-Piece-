<?php

namespace App\Models;

use App\Models\Child;
use App\Models\Classroom;
use App\Models\Nursery;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Booking extends Model
{
    // Earnings are defined here once, for the owner and the admin alike (use with earned()).
    // A completed booking earns its price; a cancelled one earns what was not refunded.
    public const GROSS_SQL = "(CASE WHEN bookings.status = 'completed' THEN bookings.price ELSE money.paid END)";
    public const REFUNDED_SQL = "(CASE WHEN bookings.status = 'completed' THEN 0 ELSE money.refunded END)";
    public const NET_SQL = '(' . self::GROSS_SQL . ' - ' . self::REFUNDED_SQL . ')';
    public const COMMISSION_SQL = 'ROUND(' . self::NET_SQL . ' * bookings.commission_rate / 100, 3)';

    // The month it counts in: the end date, or the day it was cancelled
    public const EARNED_ON_SQL = "(CASE WHEN bookings.status = 'completed' THEN bookings.end_date ELSE DATE(bookings.updated_at) END)";

    protected $fillable = [
        'parent_id', 'child_id', 'nursery_id', 'classroom_id', 'type',
        'start_date', 'end_date', 'days_of_week', 'price', 'commission_rate',
        'status', 'reject_reason', 'renewed_from_id', 'accepted_at', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date'      => 'date',
            'end_date'        => 'date',
            'price'           => 'decimal:3',
            'commission_rate' => 'decimal:2',
            'accepted_at'     => 'datetime',
            'paid_at'         => 'datetime',
        ];
    }

    public function scopeEarned(Builder $query): void
    {
        $money = Payment::settled()
            ->groupBy('booking_id')
            ->selectRaw("booking_id,
                SUM(CASE WHEN type = 'payment' THEN amount ELSE 0 END) AS paid,
                SUM(CASE WHEN type = 'refund' THEN amount ELSE 0 END) AS refunded");

        $query->leftJoinSub($money, 'money', 'money.booking_id', '=', 'bookings.id')
            ->where(fn ($q) => $q
                ->where('bookings.status', 'completed')
                ->orWhere(fn ($q) => $q
                    ->where('bookings.status', 'cancelled')
                    ->whereRaw('money.paid > money.refunded')));
    }

    // An accepted booking must be paid within the timeout, and no later than its first day
    public function paymentDeadline(int $timeoutHours): Carbon
    {
        $firstDay = Carbon::parse($this->start_date->toDateString(), 'Asia/Amman')->endOfDay()->utc();
        $timeout = $this->accepted_at?->copy()->addHours($timeoutHours);

        return $timeout && $timeout->lt($firstDay) ? $timeout : $firstDay;
    }

    // Booked days in the period; with $after, only the days that come after it
    public function countDays(?CarbonInterface $after = null): int
    {
        $weekdays = $this->days_of_week ? explode(',', $this->days_of_week) : null;
        $count = 0;

        foreach (CarbonPeriod::create($this->start_date, $this->end_date) as $date) {
            if ($weekdays && ! in_array(strtolower($date->format('D')), $weekdays, true)) {
                continue;
            }

            if (! $after || $date->toDateString() > $after->toDateString()) {
                $count++;
            }
        }

        return $count;
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function nursery(): BelongsTo
    {
        return $this->belongsTo(Nursery::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class)->withTrashed();
    }

    public function renewedFrom(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'renewed_from_id');
    }

    public function renewals(): HasMany
    {
        return $this->hasMany(Booking::class, 'renewed_from_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}