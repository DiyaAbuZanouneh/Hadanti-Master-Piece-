<?php

namespace App\Models;

use App\Models\Classroom;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Nursery extends Model
{
    protected $fillable = [
        'owner_id', 'name', 'description', 'phone', 'address', 'region', 'area_id',
        'lat', 'lng', 'logo', 'period_name', 'start_time', 'end_time',
        'daily_price', 'monthly_price', 'status', 'reject_reason',
        'license_file', 'license_number', 'license_expiry',
        'cr_file', 'cr_number', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'lat'            => 'decimal:7',
            'lng'            => 'decimal:7',
            'daily_price'    => 'decimal:3',
            'monthly_price'  => 'decimal:3',
            'license_expiry' => 'date',
            'reviewed_at'    => 'datetime',
        ];
    }

    // Nurseries parents may see, book and pay: approved, licensed until the given date, owner not blocked
    public function scopeBookable(Builder $query, ?string $until = null): void
    {
        $query->where('status', 'approved')
            ->whereDate('license_expiry', '>=', $until ?? today('Asia/Amman')->toDateString())
            ->whereHas('owner', fn ($owner) => $owner->where('status', 'active'));
    }

    // Listings show the cities the platform serves, see config/ghiras.php
    public function scopeInServedCity(Builder $query): void
    {
        $query->when(config('ghiras.cities'), fn ($q, $cities) => $q->whereIn('region', $cities));
    }

    public function hasExpiredLicense(): bool
    {
        return (bool) $this->license_expiry?->lt(today());
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function licenseRenewals(): HasMany
    {
        return $this->hasMany(LicenseRenewal::class);
    }

    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class);
    }

    public function teachers(): HasMany
    {
        return $this->hasMany(Teacher::class);
    }
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(NurseryImage::class);
    }
}