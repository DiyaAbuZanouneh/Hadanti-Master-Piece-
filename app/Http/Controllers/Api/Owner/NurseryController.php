<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Notification;
use App\Models\Nursery;
use App\Models\User;
use App\Services\CloudImages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class NurseryController extends Controller
{
    private const MAX_IMAGES = 8;
    private const MAX_DESCRIPTION = 1000;

    public function show(Request $request): JsonResponse
    {
        $nursery = $request->user()->nursery;

        return response()->json([
            'nursery' => $nursery ? $this->present($nursery) : null,
            // the choices of the area list in the forms
            'areas'   => Area::orderBy('name')->get(['id', 'name', 'name_en']),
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

    // Name, region, address and phone can be corrected any time; a rejected application uses resubmit instead
    public function updateInfo(Request $request): JsonResponse
    {
        $nursery = $request->user()->nursery;

        if (! $nursery) {
            return response()->json(['message' => 'Register your nursery first'], 409);
        }

        if ($nursery->status === 'rejected') {
            return response()->json(['message' => 'Resubmit the rejected application instead', 'code' => 'use_resubmit'], 409);
        }

        $nursery->update($request->validate([
            'name'    => ['required', 'string', 'max:150'],
            'region'  => ['required', 'string', 'max:100', ...$this->cityRule()],
            'area_id' => ['nullable', 'integer', 'exists:areas,id'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone'   => ['nullable', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
        ]));

        return response()->json([
            'message' => 'Nursery details saved',
            'nursery' => $this->present($nursery->fresh()),
        ]);
    }

    // A new license goes to the admin; the dates that decide bookings change only after approval
    public function requestRenewal(Request $request): JsonResponse
    {
        $user = $request->user();
        $nursery = $user->nursery;

        if (! $nursery) {
            return response()->json(['message' => 'Register your nursery first'], 409);
        }

        if (! in_array($nursery->status, ['approved', 'suspended'], true)) {
            return response()->json(['message' => 'Only an approved or suspended nursery can renew', 'code' => 'not_renewable'], 409);
        }

        $data = $request->validate([
            'license_number' => [
                'required', 'string', 'max:100',
                Rule::unique('nurseries', 'license_number')->ignore($nursery->id),
            ],
            'license_expiry' => ['required', 'date_format:Y-m-d', 'after:today'],
            'license_file'   => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        // The lock keeps two quick requests from both becoming pending
        $renewal = DB::transaction(function () use ($request, $nursery, $user, $data) {
            Nursery::lockForUpdate()->find($nursery->id);

            if ($nursery->licenseRenewals()->where('status', 'pending')->exists()) {
                return null;
            }

            return $nursery->licenseRenewals()->create([
                'license_number' => $data['license_number'],
                'license_expiry' => $data['license_expiry'],
                'license_file'   => $this->storeFile($request, 'license_file', $user->id),
            ]);
        });

        if (! $renewal) {
            return response()->json(['message' => 'A renewal request is already waiting', 'code' => 'renewal_pending'], 409);
        }

        foreach (User::where('role', 'admin')->where('status', 'active')->pluck('id') as $adminId) {
            Notification::create([
                'user_id' => $adminId,
                'type'    => 'license_renewal_requested',
                'title'   => 'License renewal request',
                'body'    => "{$nursery->name} - {$renewal->license_expiry->toDateString()}",
                'link'    => '/admin/nurseries?tab=renewal',
            ]);
        }

        return response()->json([
            'message' => 'Renewal request sent',
            'nursery' => $this->present($nursery->fresh()),
        ], 201);
    }

    // Description and logo: public information, so no new review by the admin
    public function updateProfile(Request $request, CloudImages $images): JsonResponse
    {
        $nursery = $request->user()->nursery;

        if (! $nursery) {
            return response()->json(['message' => 'Register your nursery first'], 409);
        }

        $data = $request->validate([
            'description' => ['nullable', 'string', 'max:' . self::MAX_DESCRIPTION],
            'logo'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        unset($data['logo']);

        $old = null;

        if ($request->hasFile('logo')) {
            try {
                $data['logo'] = $images->upload($request->file('logo'), 'hadanti/nurseries');
            } catch (\Throwable $e) {
                report($e);

                return response()->json(['message' => 'Image upload failed, try again'], 502);
            }

            $old = $nursery->logo;
        }

        $nursery->update($data);

        // The old logo goes only after the new one is saved
        $images->delete($old);

        return response()->json([
            'message' => 'Nursery profile saved',
            'nursery' => $this->present($nursery->fresh()),
        ]);
    }

    public function storeImages(Request $request, CloudImages $images): JsonResponse
    {
        $nursery = $request->user()->nursery;

        if (! $nursery) {
            return response()->json(['message' => 'Register your nursery first'], 409);
        }

        $request->validate([
            'images'   => ['required', 'array', 'min:1', 'max:' . self::MAX_IMAGES],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $files = $request->file('images');

        if ($nursery->images()->count() + count($files) > self::MAX_IMAGES) {
            return response()->json(['message' => 'A nursery can have at most ' . self::MAX_IMAGES . ' images'], 422);
        }

        $urls = [];

        try {
            foreach ($files as $file) {
                $urls[] = $images->upload($file, 'hadanti/nurseries');
            }
        } catch (\Throwable $e) {
            report($e);

            // Nothing is kept from a failed batch
            foreach ($urls as $url) {
                $images->delete($url);
            }

            return response()->json(['message' => 'Image upload failed, try again'], 502);
        }

        foreach ($urls as $url) {
            $nursery->images()->create(['path' => $url]);
        }

        return response()->json([
            'message' => 'Images added',
            'nursery' => $this->present($nursery->fresh()),
        ], 201);
    }

    public function destroyImage(Request $request, int $image, CloudImages $images): JsonResponse
    {
        $nursery = $request->user()->nursery;

        abort_unless($nursery, 404);

        // Only an image of this owner's own nursery
        $record = $nursery->images()->findOrFail($image);

        $record->delete();
        $images->delete($record->path);

        return response()->json([
            'message' => 'Image removed',
            'nursery' => $this->present($nursery->fresh()),
        ]);
    }

    // A nursery can only be registered in a city the platform serves
    private function cityRule(): array
    {
        $cities = config('ghiras.cities');

        return $cities ? [Rule::in($cities)] : [];
    }

    private function rules(?Nursery $nursery, bool $filesRequired): array
    {
        $file = ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'];

        return [
            'name'           => ['required', 'string', 'max:150'],
            'region'         => ['required', 'string', 'max:100', ...$this->cityRule()],
            'area_id' => ['nullable', 'integer', 'exists:areas,id'],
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
            'name', 'region', 'area_id', 'address', 'phone', 'start_time', 'end_time',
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
            'images'           => $nursery->images()->oldest('id')->get(['id', 'path'])
                ->map(fn ($image) => ['id' => $image->id, 'url' => $image->path]),
            // The latest request, so the owner sees whether it is waiting, approved or rejected
            'license_renewal'  => $nursery->licenseRenewals()->latest('id')->first()
                ?->only(['id', 'status', 'license_number', 'license_expiry', 'reject_reason', 'created_at']),
        ];
    }
}
