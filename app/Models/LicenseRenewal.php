<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// An owner's request to replace the nursery's license; the admin approves or rejects it
class LicenseRenewal extends Model
{
    protected $fillable = [
        'nursery_id', 'license_number', 'license_expiry', 'license_file',
        'status', 'reject_reason', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'license_expiry' => 'date',
            'reviewed_at'    => 'datetime',
        ];
    }

    public function nursery(): BelongsTo
    {
        return $this->belongsTo(Nursery::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
