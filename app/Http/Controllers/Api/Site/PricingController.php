<?php

namespace App\Http\Controllers\Api\Site;

use App\Http\Controllers\Controller;
use App\Models\CancellationPolicy;
use App\Models\CommissionSetting;
use App\Models\Nursery;
use App\Models\PaymentMethod;
use Illuminate\Http\JsonResponse;

// What a parent can expect to pay, worked out from the nurseries that are open for booking
class PricingController extends Controller
{
    public function show(): JsonResponse
    {
        $nurseries = Nursery::query()->bookable()->inServedCity();

        $summary = fn (string $column) => [
            'min' => $this->money((clone $nurseries)->min($column)),
            'avg' => $this->money((clone $nurseries)->avg($column)),
            'max' => $this->money((clone $nurseries)->max($column)),
        ];

        $policy = CancellationPolicy::current();

        return response()->json([
            'nurseries_count' => (clone $nurseries)->count(),
            'daily'           => $summary('daily_price'),
            'monthly'         => $summary('monthly_price'),
            'cheapest'        => (clone $nurseries)->orderBy('monthly_price')->limit(3)
                ->get(['id', 'name', 'region', 'daily_price', 'monthly_price']),
            'payment_methods' => PaymentMethod::orderBy('sort_order')->orderBy('id')
                ->get(['name', 'name_en', 'description', 'description_en', 'is_available']),
            'payment_timeout_hours' => CommissionSetting::current()->payment_timeout_hours,
            'policy'          => [
                'full_refund_days'       => $policy->full_refund_days,
                'partial_refund_percent' => (float) $policy->partial_refund_percent,
                'description'            => $policy->description,
            ],
        ]);
    }

    private function money(mixed $value): ?float
    {
        return $value === null ? null : round((float) $value, 3);
    }
}
