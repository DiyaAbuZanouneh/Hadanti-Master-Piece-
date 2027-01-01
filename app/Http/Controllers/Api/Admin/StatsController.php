<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Nursery;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class StatsController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'totals' => [
                'users'             => User::count(),
                'nurseries'         => Nursery::count(),
                'pending_nurseries' => Nursery::where('status', 'pending')->count(),
                'open_tickets'      => Ticket::where('status', 'open')->count(),
                'bookings'          => Booking::count(),
                'revenue'           => round((float) Payment::settled()->sum(DB::raw(Payment::NET_SQL)), 3),
                'commission'        => round((float) Booking::earned()->sum(DB::raw(Booking::COMMISSION_SQL)), 3),
                'reviews'           => Review::count(),
                'hidden_reviews'      => Review::where('is_hidden', true)->count(),
                'in_progress_tickets' => Ticket::where('status', 'in_progress')->count(),
                'closed_tickets'      => Ticket::where('status', 'closed')->count(),
                'earned_bookings'     => Booking::earned()->count(),
                'average_rating'    => round((float) Review::where('is_hidden', false)->avg('stars'), 1),
            ],
            'users_by_role' => $this->groupCount(
                User::class,
                'role',
                ['admin', 'owner', 'teacher', 'parent']
            ),
            'nurseries_by_status' => $this->groupCount(
                Nursery::class,
                'status',
                ['pending', 'approved', 'rejected', 'suspended']
            ),
            'tickets_by_status' => $this->groupCount(
                Ticket::class,
                'status',
                ['open', 'in_progress', 'closed']
            ),
            'bookings_by_status' => $this->groupCount(
                Booking::class,
                'status',
                ['pending', 'accepted', 'rejected', 'paid', 'cancelled', 'completed', 'expired']
            ),
            'bookings_by_type' => $this->groupCount(
                Booking::class,
                'type',
                ['daily', 'monthly']
            ),
            'users_per_month'   => $this->usersPerMonth(),
            'revenue_per_month' => $this->revenuePerMonth(),
            'reviews_by_stars'  => $this->reviewsByStars(),
            'expiring_licenses' => $this->expiringLicenses(),
        ]);
    }

    private function groupCount(string $model, string $column, array $keys): array
    {
        $counts = $model::query()
            ->selectRaw("{$column}, COUNT(*) as total")
            ->groupBy($column)
            ->pluck('total', $column);

        return collect($keys)
            ->mapWithKeys(fn ($key) => [$key => (int) ($counts[$key] ?? 0)])
            ->all();
    }

    private function usersPerMonth(): array
    {
        return collect(range(5, 0))->map(function ($i) {
            $start = now()->startOfMonth()->subMonths($i);

            return [
                'month' => $start->format('Y-m'),
                'count' => User::whereBetween('created_at', [$start, $start->copy()->endOfMonth()])->count(),
            ];
        })->all();
    }

    private function revenuePerMonth(): array
    {
        return collect(range(5, 0))->map(function ($i) {
            $start = now()->startOfMonth()->subMonths($i);

            return [
                'month' => $start->format('Y-m'),
                'total' => round((float) Payment::settled()
                    ->whereBetween('payments.created_at', [$start, $start->copy()->endOfMonth()])
                    ->sum(DB::raw(Payment::NET_SQL)), 3),
            ];
        })->all();
    }


    private function expiringLicenses(): array
    {
        return Nursery::whereIn('status', ['approved', 'suspended'])
            ->whereNotNull('license_expiry')
            ->whereDate('license_expiry', '<=', today()->addDays(30))
            ->orderBy('license_expiry')
            ->get(['id', 'name', 'status', 'license_expiry'])
            ->map(fn (Nursery $nursery) => [
                'id'             => $nursery->id,
                'name'           => $nursery->name,
                'status'         => $nursery->status,
                'license_expiry' => $nursery->license_expiry->toDateString(),
                'days_left'      => (int) today()->diffInDays($nursery->license_expiry),
            ])
            ->all();
    }

    private function reviewsByStars(): array
    {
        $counts = Review::where('is_hidden', false)
            ->selectRaw('stars, COUNT(*) as total')
            ->groupBy('stars')
            ->pluck('total', 'stars');

        return collect([1, 2, 3, 4, 5])
            ->mapWithKeys(fn ($stars) => [$stars => (int) ($counts[$stars] ?? 0)])
            ->all();
    }
}