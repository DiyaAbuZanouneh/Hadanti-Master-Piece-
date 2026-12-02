<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NurseryImage extends Model
{
    protected $fillable = ['nursery_id', 'path'];

    public function nursery(): BelongsTo
    {
        return $this->belongsTo(Nursery::class);
    }
}