<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CancellationPolicy extends Model
{
    protected $fillable = [
        'full_refund_days', 'partial_refund_percent', 'description',
    ];

    protected function casts(): array
    {
        return [
            'full_refund_days'       => 'integer',
            'partial_refund_percent' => 'decimal:2',
        ];
    }

    public static function current(): self
    {
        return static::query()->first() ?? static::create([])->refresh();
    }
}