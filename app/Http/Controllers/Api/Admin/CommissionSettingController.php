<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommissionSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommissionSettingController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(CommissionSetting::current());
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'default_rate'          => ['required', 'numeric', 'decimal:0,2', 'between:0,100'],
            'payment_timeout_hours' => ['required', 'integer', 'between:24,720'],
        ]);

        $setting = CommissionSetting::current();
        $setting->update($data);

        return response()->json([
            'message' => 'Settings updated',
            'setting' => $setting,
        ]);
    }
}