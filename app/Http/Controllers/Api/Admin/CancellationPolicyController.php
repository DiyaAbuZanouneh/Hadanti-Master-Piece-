<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\CancellationPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CancellationPolicyController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(CancellationPolicy::current());
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'full_refund_days'       => ['required', 'integer', 'between:0,365'],
            'partial_refund_percent' => ['required', 'numeric', 'decimal:0,2', 'between:0,100'],
            'description'            => ['nullable', 'string', 'max:2000'],
        ]);

        $policy = CancellationPolicy::current();
        $policy->update($data);

        return response()->json([
            'message' => 'Cancellation policy updated',
            'policy'  => $policy,
        ]);
    }
}