<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AreaController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Area::withCount('nurseries')->orderBy('name')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $area = Area::create($this->data($request));

        return response()->json(['message' => 'Area created', 'area' => $area], 201);
    }

    public function update(Request $request, Area $area): JsonResponse
    {
        $area->update($this->data($request, $area));

        return response()->json(['message' => 'Area updated', 'area' => $area]);
    }

    public function destroy(Area $area): JsonResponse
    {
        if ($area->nurseries()->exists()) {
            return response()->json(['message' => 'Nurseries are in this area, move them first'], 409);
        }

        $area->delete();

        return response()->json(['message' => 'Area deleted']);
    }

    private function data(Request $request, ?Area $area = null): array
    {
        return $request->validate([
            'name'    => ['required', 'string', 'max:100', Rule::unique('areas', 'name')->ignore($area?->id)],
            'name_en' => ['nullable', 'string', 'max:100'],
        ]);
    }
}
