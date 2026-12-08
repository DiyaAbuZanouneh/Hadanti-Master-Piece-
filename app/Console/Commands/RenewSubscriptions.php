<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\Notification;
use App\Services\Subscriptions;
use Illuminate\Console\Command;

class RenewSubscriptions extends Command
{
    protected $signature = 'bookings:renew';

    protected $description = 'Create the next month of monthly subscriptions that are about to end';

    public function handle(Subscriptions $subscriptions): int
    {
        $today = today('Asia/Amman');
        $renewed = 0;

        // Ending within three days of the new month, which is the time to pay it
        $ending = Booking::with('nursery')
            ->where('type', 'monthly')
            ->where('status', 'paid')
            ->whereDate('end_date', '>=', $today->toDateString())
            ->whereDate('end_date', '<=', $today->copy()->addDays(2)->toDateString())
            ->whereDoesntHave('renewals')
            ->whereDoesntHave('tickets', fn ($ticket) => $ticket
                ->where('category', 'cancellation')
                ->where('status', '!=', 'closed'))
            ->get();

        foreach ($ending as $current) {
            $start = $current->end_date->copy()->addDay();

            $next = new Booking([
                'parent_id'       => $current->parent_id,
                'child_id'        => $current->child_id,
                'nursery_id'      => $current->nursery_id,
                'classroom_id'    => $current->classroom_id,
                'type'            => 'monthly',
                'start_date'      => $start,
                'end_date'        => $start->copy()->addMonthNoOverflow()->subDay(),
                'days_of_week'    => $current->days_of_week,
                'renewed_from_id' => $current->id,
            ]);

            if ($subscriptions->reserve($next)) {
                $this->notifyFailure($current);

                continue;
            }

            $this->notify($current->parent_id, 'booking_renewed', 'Subscription renewed', $next, '/parent/bookings');
            $this->notify($current->nursery->owner_id, 'booking_renewed', 'Subscription renewed', $next, '/owner/bookings');
            $renewed++;
        }

        $this->info("Renewed: {$renewed}");

        return self::SUCCESS;
    }

    // The job runs daily, so the parent is told only the first time
    private function notifyFailure(Booking $current): void
    {
        $told = Notification::where('user_id', $current->parent_id)
            ->where('type', 'renewal_failed')
            ->where('body', "#{$current->id} - {$current->nursery->name}")
            ->exists();

        if (! $told) {
            $this->notify($current->parent_id, 'renewal_failed', 'Subscription was not renewed', $current, '/parent/bookings');
        }
    }

    private function notify(int $userId, string $type, string $title, Booking $booking, string $link): void
    {
        Notification::create([
            'user_id' => $userId,
            'type'    => $type,
            'title'   => $title,
            'body'    => "#{$booking->id} - " . $booking->nursery->name,
            'link'    => $link,
        ]);
    }
}
