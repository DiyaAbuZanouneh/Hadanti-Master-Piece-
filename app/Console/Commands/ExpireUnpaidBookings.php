<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\CommissionSetting;
use App\Models\Notification;
use App\Services\StripeCheckout;
use Illuminate\Console\Command;
use Throwable;

class ExpireUnpaidBookings extends Command
{
    protected $signature = 'bookings:expire';

    protected $description = 'Expire accepted bookings that were not paid in time';

    public function handle(StripeCheckout $checkout): int
    {
        $hours = CommissionSetting::current()->payment_timeout_hours;
        $expired = 0;
        $failed = 0;

        $overdue = Booking::with('nursery')
            ->where('status', 'accepted')
            ->get()
            ->filter(fn (Booking $booking) => $booking->paymentDeadline($hours)->isPast());

        foreach ($overdue as $booking) {
            try {
                // Paid at the last moment: it is now a paid booking
                if ($checkout->closeOpen($booking)) {
                    continue;
                }
            } catch (Throwable $e) {
                // Stripe cannot be asked, so the booking waits for the next run
                report($e);
                $failed++;

                continue;
            }

            // The condition is part of the update, so a booking changed meanwhile is left alone
            $changed = Booking::whereKey($booking->id)
                ->where('status', 'accepted')
                ->update(['status' => 'expired']);

            if (! $changed) {
                continue;
            }

            $this->notify($booking, $booking->parent_id, '/parent/bookings');
            $this->notify($booking, $booking->nursery->owner_id, '/owner/bookings');
            $expired++;
        }

        $this->info("Expired: {$expired}, failed: {$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function notify(Booking $booking, int $userId, string $link): void
    {
        Notification::create([
            'user_id' => $userId,
            'type'    => 'booking_expired',
            'title'   => 'Booking expired',
            'body'    => "#{$booking->id} - {$booking->nursery->name}",
            'link'    => $link,
        ]);
    }
}
