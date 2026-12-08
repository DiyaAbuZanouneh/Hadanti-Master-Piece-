<?php

namespace App\Console\Commands;

use App\Mail\LicenseExpiryReminder;
use App\Mail\NurseryStatusChanged;
use App\Models\Notification;
use App\Models\Nursery;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendLicenseReminders extends Command
{
    protected $signature = 'nurseries:license-reminders';

    protected $description = 'Warn 30, 7 and 1 days before a license expires, and suspend expired nurseries';

    private const DAYS = [30, 7, 1];

    public function handle(): int
    {
        $adminIds = User::where('role', 'admin')->where('status', 'active')->pluck('id');
        $sent = 0;
        $failed = 0;

        foreach (self::DAYS as $days) {
            $nurseries = Nursery::with('owner')
                ->where('status', 'approved')
                ->whereDate('license_expiry', today()->addDays($days))
                ->get();

            foreach ($nurseries as $nursery) {
                $date = $nursery->license_expiry->toDateString();
                $key = "license-reminder:{$nursery->id}:{$date}:{$days}";

                // Skip if this reminder was already sent
                if (! Cache::add($key, true, now()->addDays(2))) {
                    continue;
                }

                try {
                    Mail::to($nursery->owner->email)->send(new LicenseExpiryReminder($nursery, $days));
                } catch (Throwable $e) {
                    Cache::forget($key);
                    report($e);
                    $this->error("Failed for nursery #{$nursery->id}");
                    $failed++;

                    continue;
                }

                $this->notify($nursery, $adminIds, 'license_expiring', 'License expiring', "{$nursery->name} - {$date} ({$days})");

                $sent++;
            }
        }

        $suspended = $this->suspendExpired($adminIds);

        $this->info("Sent: {$sent}, failed: {$failed}, suspended: {$suspended}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function suspendExpired(Collection $adminIds): int
    {
        $expired = Nursery::with('owner')
            ->where('status', 'approved')
            ->whereDate('license_expiry', '<', today('Asia/Amman')->toDateString())
            ->get();

        foreach ($expired as $nursery) {
            $nursery->update(['status' => 'suspended']);

            $date = $nursery->license_expiry->toDateString();
            $this->notify($nursery, $adminIds, 'license_expired', 'License expired', "{$nursery->name} - {$date}");

            rescue(fn () => Mail::to($nursery->owner->email)->send(new NurseryStatusChanged($nursery, 'suspended')));
        }

        return $expired->count();
    }

    // The owner and every admin get the same in-app notification, each with their own page
    private function notify(Nursery $nursery, Collection $adminIds, string $type, string $title, string $body): void
    {
        $links = [$nursery->owner_id => '/owner'];

        foreach ($adminIds as $adminId) {
            $links[$adminId] = '/admin/nurseries';
        }

        foreach ($links as $userId => $link) {
            Notification::create([
                'user_id' => $userId,
                'type'    => $type,
                'title'   => $title,
                'body'    => $body,
                'link'    => $link,
            ]);
        }
    }
}
