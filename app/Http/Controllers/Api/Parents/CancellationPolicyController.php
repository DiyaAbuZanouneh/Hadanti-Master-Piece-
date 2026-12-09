<?php

namespace App\Http\Controllers\Api\Parents;

use App\Http\Controllers\Controller;
use App\Models\CancellationPolicy;
use Illuminate\Http\JsonResponse;

class CancellationPolicyController extends Controller
{
    // The policy the parent agrees to; only what is needed to show it
    public function show(): JsonResponse
    {
        $policy = CancellationPolicy::current();

        return response()->json([
            'full_refund_days'       => $policy->full_refund_days,
            'partial_refund_percent' => (float) $policy->partial_refund_percent,
            'description'            => $policy->description,
        ]);
    }
}
