<?php

namespace App\Models;

use Carbon\CarbonInterface;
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

    public function refundPercentFor(CarbonInterface $startDate, CarbonInterface $requestedAt): float
    {
        $daysBefore = (int) $requestedAt->copy()->startOfDay()
            ->diffInDays($startDate->copy()->startOfDay(), false);

        if ($daysBefore <= 0) {
            return 0;
        }

        return $daysBefore >= $this->full_refund_days
            ? 100
            : (float) $this->partial_refund_percent;
    }
}