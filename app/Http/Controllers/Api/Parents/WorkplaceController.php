<?php

namespace App\Http\Controllers\Api\Parents;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkplaceController extends Controller
{
    private const FIELDS = ['work_region', 'work_address', 'work_lat', 'work_lng'];

    public function show(Request $request): JsonResponse
    {
        return response()->json(['workplace' => $request->user()->only(self::FIELDS)]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'work_region'  => ['required', 'string', 'max:100'],
            'work_address' => ['nullable', 'string', 'max:255'],
            'work_lat'     => ['nullable', 'numeric', 'between:-90,90', 'required_with:work_lng'],
            'work_lng'     => ['nullable', 'numeric', 'between:-180,180', 'required_with:work_lat'],
        ]);

        $request->user()->update($data);

        return response()->json([
            'message'   => 'Workplace saved',
            'workplace' => $request->user()->only(self::FIELDS),
        ]);
    }
}