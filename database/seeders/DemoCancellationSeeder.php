<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Ticket;
use Illuminate\Database\Seeder;

class DemoCancellationSeeder extends Seeder
{
    public function run(): void
    {
        if (Ticket::where('category', 'cancellation')->exists()) {
            $this->command?->warn('Cancellation requests already exist, skipping.');

            return;
        }

        $bookings = Booking::where('status', 'paid')
            ->whereHas('parent', fn ($q) => $q->where('email', 'like', '%@demo.test'))
            ->take(3)
            ->get();

        // Days until start: full refund, partial refund, no refund
        $offsets = [10, 1, -1];

        foreach ($bookings as $i => $booking) {
            $start = now()->addDays($offsets[$i]);
            $end = $booking->type === 'monthly' ? $start->copy()->addDays(29) : $start->copy();

            $booking->update([
                'start_date' => $start->toDateString(),
                'end_date'   => $end->toDateString(),
            ]);

            Ticket::create([
                'user_id'     => $booking->parent_id,
                'nursery_id'  => $booking->nursery_id,
                'booking_id'  => $booking->id,
                'type'        => 'inquiry',
                'category'    => 'cancellation',
                'description' => 'أرغب بإلغاء الحجز',
            ]);
        }
    }
}
