<?php

namespace App\Console\Commands;

use App\Models\Booking;
use Illuminate\Console\Command;

class CompleteFinishedBookings extends Command
{
    protected $signature = 'bookings:complete';

    protected $description = 'Mark paid bookings as completed after their end date';

    public function handle(): int
    {
        // end_date is a local date, so "today" is taken in Amman, not UTC
        $count = Booking::where('status', 'paid')
            ->whereDate('end_date', '<', today('Asia/Amman')->toDateString())
            ->update(['status' => 'completed']);

        $this->info("Completed bookings: {$count}");

        return self::SUCCESS;
    }
}