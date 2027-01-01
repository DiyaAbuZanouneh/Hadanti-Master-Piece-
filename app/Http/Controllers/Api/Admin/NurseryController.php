<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Nursery;
use App\Services\CloudImages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Mail\NurseryStatusChanged;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class NurseryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status'  => ['nullable', 'in:pending,approved,rejected,suspended'],
            'search'  => ['nullable', 'string', 'max:100'],
            'renewal' => ['nullable', 'boolean'],
        ]);

        // the search narrows both the list and the numbers on the tabs
        $found = fn () => Nursery::query()
            ->when($request->search, fn ($q, $search) => $q->where('name', 'like', "%{$search}%"));
        $withRenewal = fn ($q) => $q->whereHas('licenseRenewals', fn ($r) => $r->where('status', 'pending'));

        $byStatus = $found()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $counts = ['all' => (int) $byStatus->sum()];
        foreach (['pending', 'approved', 'rejected', 'suspended'] as $status) {
            $counts[$status] = (int) ($byStatus[$status] ?? 0);
        }
        $counts['renewal'] = $found()->tap($withRenewal)->count();

        $nurseries = $found()->with(['owner:id,name,email,phone', 'images:id,nursery_id,path'])
            ->withCount(['licenseRenewals as pending_renewals_count' => fn ($q) => $q->where('status', 'pending')])
            // Only nurseries with a license renewal waiting for review
            ->when($request->boolean('renewal'), $withRenewal)
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(6);

        return response()->json($nurseries->toArray() + ['counts' => $counts]);
    }

    public function show(Nursery $nursery): JsonResponse
    {
        $visible = fn ($q) => $q->where('is_hidden', false);

        $nursery->load(
            'owner:id,name,email,phone',
            'reviewer:id,name',
            'area:id,name',
            'images:id,nursery_id,path',
            'classrooms:id,nursery_id,name,age_group_id,capacity',
            'classrooms.ageGroup:id,name',
            'classrooms.teacher:id,user_id,classroom_id',
            'classrooms.teacher.user:id,name',
            'teachers:id,user_id,nursery_id,classroom_id,specialization,status',
            'teachers.user:id,name,phone',
            'teachers.classroom:id,name'
        )
            ->loadCount(['bookings', 'reviews' => $visible])
            ->loadAvg(['reviews' => $visible], 'stars');

        // The waiting renewal request; the file path stays on the server
        $nursery->load(['licenseRenewals' => fn ($q) => $q
            ->select('id', 'nursery_id', 'license_number', 'license_expiry', 'status', 'created_at')
            ->where('status', 'pending')
            ->latest('id')]);

        return response()->json($nursery);
    }

    public function file(Nursery $nursery, string $type): StreamedResponse
    {
        $path = $type === 'license' ? $nursery->license_file : $nursery->cr_file;

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */


        $disk = Storage::disk(config('filesystems.private_disk'));

        abort_unless($path && $disk->exists($path), 404, 'File not found');
        abort_unless(
            in_array($disk->mimeType($path), ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true),
            415,
            'Unsupported file type'
        );

        return $disk->response($path);
    }

    public function approve(Request $request, Nursery $nursery): JsonResponse
    {
        if ($nursery->status !== 'pending') {
            return response()->json([
                'message' => 'Only pending nurseries can be reviewed',
            ], 409);
        }

        if ($nursery->hasExpiredLicense()) {
            return $this->licenseExpired();
        }

        $nursery->update([
            'status'        => 'approved',
            'reject_reason' => null,
            'reviewed_by'   => $request->user()->id,
            'reviewed_at'   => now(),
        ]);

        $this->notifyOwner($nursery, 'approved');

        return response()->json([
            'message' => 'Nursery approved',
            'nursery' => $nursery,
        ]);
    }

    public function reject(Request $request, Nursery $nursery): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        if ($nursery->status !== 'pending') {
            return response()->json([
                'message' => 'Only pending nurseries can be reviewed',
            ], 409);
        }

        $nursery->update([
            'status'        => 'rejected',
            'reject_reason' => $data['reason'],
            'reviewed_by'   => $request->user()->id,
            'reviewed_at'   => now(),
        ]);

        $this->notifyOwner($nursery, 'rejected');

        return response()->json([
            'message' => 'Nursery rejected',
            'nursery' => $nursery,
        ]);
    }

    public function suspend(Nursery $nursery): JsonResponse
    {
        if ($nursery->status !== 'approved') {
            return response()->json([
                'message' => 'Only approved nurseries can be suspended',
            ], 409);
        }

        $nursery->update(['status' => 'suspended']);

        $this->notifyOwner($nursery, 'suspended');

        return response()->json([
            'message' => 'Nursery suspended',
            'nursery' => $nursery,
        ]);
    }

    public function activate(Nursery $nursery): JsonResponse
    {
        if ($nursery->status !== 'suspended') {
            return response()->json([
                'message' => 'Only suspended nurseries can be activated',
            ], 409);
        }

        if ($nursery->hasExpiredLicense()) {
            return $this->licenseExpired();
        }

        $nursery->update(['status' => 'approved']);

        $this->notifyOwner($nursery, 'activated');

        return response()->json([
            'message' => 'Nursery activated',
            'nursery' => $nursery,
        ]);
    }


    public function updateLicense(Request $request, Nursery $nursery): JsonResponse
    {

        $data = $request->validate([
            'license_number' => [
                'required', 'string', 'max:100',
                Rule::unique('nurseries', 'license_number')->ignore($nursery->id),
            ],
            'license_expiry' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);


        if (! in_array($nursery->status, ['approved', 'suspended'], true)) {
            return response()->json([
                'message' => 'Only approved or suspended nurseries can be updated',
            ], 409);
        }

        $nursery->update($data);

        return response()->json([
            'message' => 'License updated',
            'nursery' => $nursery,
        ]);
    }

    // Fixes a wrong name, address or phone; the status stays as it is. The action log records who changed what
    public function updateInfo(Request $request, Nursery $nursery): JsonResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:150'],
            'region'      => ['required', 'string', 'max:100'],
            'area_id'     => ['sometimes', 'nullable', 'integer', 'exists:areas,id'],
            'address'     => ['nullable', 'string', 'max:255'],
            'phone'       => ['nullable', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $nursery->update($data);

        $this->tellOwner($nursery, 'Nursery details edited by the admin');

        return response()->json(['message' => 'Nursery updated', 'nursery' => $nursery]);
    }

    // The admin removes content, never writes it for the owner
    public function clearDescription(Nursery $nursery): JsonResponse
    {
        $nursery->update(['description' => null]);

        $this->tellOwner($nursery, 'Nursery description removed by the admin');

        return response()->json(['message' => 'Description removed']);
    }

    public function clearLogo(Nursery $nursery, CloudImages $images): JsonResponse
    {
        $old = $nursery->logo;

        $nursery->update(['logo' => null]);
        $images->delete($old);

        $this->tellOwner($nursery, 'Nursery logo removed by the admin');

        return response()->json(['message' => 'Logo removed']);
    }

    public function destroyImage(Nursery $nursery, int $image, CloudImages $images): JsonResponse
    {
        // Only an image of this nursery
        $record = $nursery->images()->findOrFail($image);

        $record->delete();
        $images->delete($record->path);

        $this->tellOwner($nursery, 'A gallery image was removed by the admin');

        return response()->json(['message' => 'Image removed']);
    }

    private function tellOwner(Nursery $nursery, string $title): void
    {
        Notification::create([
            'user_id' => $nursery->owner_id,
            'type'    => 'nursery_edited',
            'title'   => $title,
            'body'    => $nursery->name,
            'link'    => '/owner',
        ]);
    }

    private function licenseExpired(): JsonResponse
    {
        return response()->json([
            'message' => 'The nursery license has expired',
            'code'    => 'license_expired',
        ], 409);
    }

    private function notifyOwner(Nursery $nursery, string $event): void
    {
        rescue(fn () => Mail::to($nursery->owner)->send(new NurseryStatusChanged($nursery, $event)));
    }
}