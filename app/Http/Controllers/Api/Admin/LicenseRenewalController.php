<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Mail\NurseryStatusChanged;
use App\Models\LicenseRenewal;
use App\Models\Notification;
use App\Models\Nursery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LicenseRenewalController extends Controller
{
    public function file(LicenseRenewal $renewal): StreamedResponse
    {
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk(config('filesystems.private_disk'));

        abort_unless($renewal->license_file && $disk->exists($renewal->license_file), 404, 'File not found');
        abort_unless(
            in_array($disk->mimeType($renewal->license_file), ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true),
            415,
            'Unsupported file type'
        );

        return $disk->response($renewal->license_file);
    }

    public function approve(Request $request, LicenseRenewal $renewal): JsonResponse
    {
        $result = DB::transaction(function () use ($request, $renewal) {
            $locked = LicenseRenewal::lockForUpdate()->findOrFail($renewal->id);
            $nursery = Nursery::lockForUpdate()->findOrFail($locked->nursery_id);

            if ($locked->status !== 'pending') {
                return ['error' => 'already_reviewed'];
            }

            if ($locked->license_expiry->lte(today('Asia/Amman'))) {
                return ['error' => 'license_expired'];
            }

            // Another nursery may have taken the number while the request waited
            if (Nursery::where('license_number', $locked->license_number)->whereKeyNot($nursery->id)->exists()) {
                return ['error' => 'license_taken'];
            }

            // A suspension with an expired license was almost surely the automatic one, so it ends now
            $reactivate = $nursery->status === 'suspended' && $nursery->hasExpiredLicense();
            $oldFile = $nursery->license_file;

            $nursery->update([
                'license_number' => $locked->license_number,
                'license_expiry' => $locked->license_expiry,
                'license_file'   => $locked->license_file,
            ] + ($reactivate ? ['status' => 'approved'] : []));

            $locked->update([
                'status'      => 'approved',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            return ['nursery' => $nursery, 'old_file' => $oldFile, 'reactivated' => $reactivate];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => 'This request cannot be approved', 'code' => $result['error']], 409);
        }

        // The replaced license file goes only after the new data is saved
        if ($result['old_file'] && $result['old_file'] !== $renewal->license_file) {
            Storage::disk(config('filesystems.private_disk'))->delete($result['old_file']);
        }

        $nursery = $result['nursery'];

        $this->notifyOwner($nursery, 'license_renewal_approved', 'License renewal approved', $renewal->license_expiry->toDateString());

        if ($result['reactivated']) {
            rescue(fn () => Mail::to($nursery->owner->email)->send(new NurseryStatusChanged($nursery, 'activated')));
        }

        return response()->json([
            'message'     => 'License renewal approved',
            'reactivated' => $result['reactivated'],
        ]);
    }

    public function reject(Request $request, LicenseRenewal $renewal): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $changed = LicenseRenewal::whereKey($renewal->id)
            ->where('status', 'pending')
            ->update([
                'status'        => 'rejected',
                'reject_reason' => $data['reason'],
                'reviewed_by'   => $request->user()->id,
                'reviewed_at'   => now(),
            ]);

        if (! $changed) {
            return response()->json(['message' => 'This request was already reviewed', 'code' => 'already_reviewed'], 409);
        }

        $this->notifyOwner($renewal->nursery, 'license_renewal_rejected', 'License renewal rejected', $data['reason']);

        return response()->json(['message' => 'License renewal rejected']);
    }

    private function notifyOwner(Nursery $nursery, string $type, string $title, string $body): void
    {
        Notification::create([
            'user_id' => $nursery->owner_id,
            'type'    => $type,
            'title'   => $title,
            'body'    => $body,
            'link'    => '/owner',
        ]);
    }
}
