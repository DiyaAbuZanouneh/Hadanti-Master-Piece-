<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Models\Nursery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class NurseryController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $nursery = $request->user()->nursery;

        return response()->json([
            'nursery' => $nursery ? $this->present($nursery) : null,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->nursery) {
            return response()->json(['message' => 'You already registered a nursery'], 409);
        }

        $data = $request->validate($this->rules(null, true));

        $nursery = Nursery::create([
            'owner_id'     => $user->id,
            'license_file' => $this->storeFile($request, 'license_file', $user->id),
            'cr_file'      => $this->storeFile($request, 'cr_file', $user->id),
        ] + $this->fields($data));

        return response()->json([
            'message' => 'Nursery submitted for review',
            'nursery' => $this->present($nursery),
        ], 201);
    }

    public function resubmit(Request $request): JsonResponse
    {
        $user = $request->user();
        $nursery = $user->nursery;

        if (! $nursery || $nursery->status !== 'rejected') {
            return response()->json(['message' => 'Only a rejected application can be resubmitted'], 409);
        }

        $data = $request->validate($this->rules($nursery, false));

        $files = [];

        foreach (['license_file', 'cr_file'] as $key) {
            if ($request->hasFile($key)) {
                $this->deleteFile($nursery->{$key});
                $files[$key] = $this->storeFile($request, $key, $user->id);
            }
        }

        // reject_reason stays so the admin can see what was asked before
        $nursery->update($files + $this->fields($data) + ['status' => 'pending']);

        return response()->json([
            'message' => 'Application resubmitted',
            'nursery' => $this->present($nursery->fresh()),
        ]);
    }


    public function updateSchedule(Request $request): JsonResponse
    {
        $nursery = $request->user()->nursery;

        if (! $nursery) {
            return response()->json(['message' => 'Register your nursery first'], 409);
        }

        $price = ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:9999999'];

        $nursery->update($request->validate([
            'period_name'   => ['nullable', 'string', 'max:50'],
            'start_time'    => ['required', 'date_format:H:i'],
            'end_time'      => ['required', 'date_format:H:i', 'after:start_time'],
            'daily_price'   => $price,
            'monthly_price' => $price,
        ]));

        return response()->json([
            'message' => 'Schedule and prices saved',
            'nursery' => $this->present($nursery->fresh()),
        ]);
    }


    public function updateLocation(Request $request): JsonResponse
    {
        $nursery = $request->user()->nursery;

        if (! $nursery) {
            return response()->json(['message' => 'Register your nursery first'], 409);
        }

        $nursery->update($request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]));

        return response()->json([
            'message' => 'Location saved',
            'nursery' => $this->present($nursery->fresh()),
        ]);
    }

    private function rules(?Nursery $nursery, bool $filesRequired): array
    {
        $file = ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'];

        return [
            'name'           => ['required', 'string', 'max:150'],
            'region'         => ['required', 'string', 'max:100'],
            'address'        => ['nullable', 'string', 'max:255'],
            'phone'          => ['nullable', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'start_time'     => ['required', 'date_format:H:i'],
            'end_time'       => ['required', 'date_format:H:i', 'after:start_time'],
            'license_number' => [
                'required', 'string', 'max:100',
                Rule::unique('nurseries', 'license_number')->ignore($nursery?->id),
            ],
            'license_expiry' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'cr_number'      => ['required', 'string', 'max:100'],
            'license_file'   => [$filesRequired ? 'required' : 'sometimes', ...$file],
            'cr_file'        => [$filesRequired ? 'required' : 'sometimes', ...$file],
        ];
    }

    // Only the columns the owner may write, never the status or the review data
    private function fields(array $data): array
    {
        return array_intersect_key($data, array_flip([
            'name', 'region', 'address', 'phone', 'start_time', 'end_time',
            'license_number', 'license_expiry', 'cr_number',
        ]));
    }

    private function storeFile(Request $request, string $key, int $ownerId): string
    {
        return $request->file($key)->store("nurseries/{$ownerId}", config('filesystems.private_disk'));
    }

    private function deleteFile(?string $path): void
    {
        if ($path) {
            Storage::disk(config('filesystems.private_disk'))->delete($path);
        }
    }

    // File paths stay on the server; the owner only needs to know a file exists
    private function present(Nursery $nursery): array
    {
        return $nursery->makeHidden(['license_file', 'cr_file'])->toArray() + [
            'has_license_file' => (bool) $nursery->license_file,
            'has_cr_file'      => (bool) $nursery->cr_file,
        ];
    }
}
