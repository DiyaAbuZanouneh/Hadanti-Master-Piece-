<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Area extends Model
{
    protected $fillable = ['name', 'name_en'];

    public function nurseries(): HasMany
    {
        return $this->hasMany(Nursery::class);
    }
}
