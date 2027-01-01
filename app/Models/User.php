<?php

namespace App\Models;

use App\Models\Nursery;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements HasLocalePreference
{
    use HasApiTokens;
    use HasFactory;
    use Notifiable;

    protected $fillable = [
    'name', 'email', 'email_verified_at', 'phone', 'password_hash', 'role', 'status',
    'must_change_password', 'work_region', 'work_address',
    'work_lat', 'work_lng', 'photo', 'cover', 'locale',
    ];

    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password_hash'        => 'hashed',
            'email_verified_at'    => 'datetime',
            'must_change_password' => 'boolean',
            'work_lat'             => 'decimal:7',
            'work_lng'             => 'decimal:7',
        ];
    }

    // Mail::to($user) writes the email in this language
    public function preferredLocale(): string
    {
        return $this->locale ?: 'ar';
    }

    public function nursery(): HasOne
    {
        return $this->hasOne(Nursery::class, 'owner_id');
    }

    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class);
    }

    public function issueToken(bool $remember = false): string
    {
        $expiresAt = $remember ? now()->addDays(30) : now()->addHours(8);

        return $this->createToken('auth_token', ['*'], $expiresAt)->plainTextToken;
    }


    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function children(): HasMany
    {
        return $this->hasMany(Child::class, 'parent_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'parent_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'parent_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function userNotifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}
