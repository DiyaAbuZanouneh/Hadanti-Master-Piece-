<?php

namespace App\Http\Controllers\Api\Parents;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChildController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'children' => $request->user()->children()
                ->orderBy('name')
                ->get(['id', 'name', 'birth_date', 'gender', 'notes']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        // parent_id comes from the relation, never from the request
        $child = $request->user()->children()->create($this->validated($request));

        return response()->json(['message' => 'Child added', 'child' => $child], 201);
    }

    public function update(Request $request, int $child): JsonResponse
    {
        // Another parent's child gives 404
        $record = $request->user()->children()->findOrFail($child);
        $record->update($this->validated($request));

        return response()->json(['message' => 'Child updated', 'child' => $record]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name'       => ['required', 'string', 'max:150'],
            'birth_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:' . today('Asia/Amman')->toDateString()],
            'gender'     => ['nullable', 'in:male,female'],
            'notes'      => ['nullable', 'string', 'max:2000'],
        ]);
    }
}