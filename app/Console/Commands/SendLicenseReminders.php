<?php

namespace App\Console\Commands;

use App\Mail\LicenseExpiryReminder;
use App\Models\Notification;
use App\Models\Nursery;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendLicenseReminders extends Command
{
    protected $signature = 'nurseries:license-reminders';

    protected $description = 'Email nursery owners 30, 7 and 1 days before their license expires';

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

                foreach ($adminIds as $adminId) {
                    Notification::create([
                        'user_id' => $adminId,
                        'type'    => 'license_expiring',
                        'title'   => 'License expiring',
                        'body'    => "{$nursery->name} - {$date} ({$days})",
                        'link'    => '/admin/nurseries',
                    ]);
                }

                $sent++;
            }
        }

        $this->info("Sent: {$sent}, failed: {$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}