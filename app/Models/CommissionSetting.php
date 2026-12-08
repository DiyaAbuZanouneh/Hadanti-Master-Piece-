<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommissionSetting extends Model
{
    protected $fillable = ['default_rate', 'payment_timeout_hours'];

    protected function casts(): array
    {
        return [
            'default_rate'          => 'decimal:2',
            'payment_timeout_hours' => 'integer',
        ];
    }

    public static function current(): self
    {
        return static::query()->first() ?? static::create([])->refresh();
    }
}