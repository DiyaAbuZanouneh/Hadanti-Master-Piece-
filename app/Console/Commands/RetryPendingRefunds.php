<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Services\RefundService;
use Illuminate\Console\Command;

class RetryPendingRefunds extends Command
{
    protected $signature = 'refunds:retry';

    protected $description = 'Send the refunds that are still pending to Stripe again';

    public function handle(RefundService $refunds): int
    {
        // A refund younger than five minutes is still being sent by the request that created it
        $pending = Payment::where('type', 'refund')
            ->where('status', 'pending')
            ->where('created_at', '<=', now()->subMinutes(5))
            ->oldest('id')
            ->limit(50)
            ->get();

        foreach ($pending as $refund) {
            $refunds->process($refund);
        }

        $this->info("Tried: {$pending->count()}");

        return self::SUCCESS;
    }
}
