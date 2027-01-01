<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminLogController extends Controller
{
    private const GROUPS = [
        'nursery', 'user', 'booking', 'ticket', 'review', 'age_group', 'area', 'payment_method',
        'commission_setting', 'cancellation_policy', 'cancellation_request', 'profile',
        'faq', 'contact_message',
    ];

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'group'  => ['nullable', Rule::in(self::GROUPS)],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $logs = AdminLog::with('user:id,name')
            ->when($request->group, fn ($q, $group) => $q->where('action', 'like', "{$group}.%"))
            ->when($request->search, function ($q, $search) {
                $like = "%{$search}%";

                $q->where(function ($q) use ($like) {
                    $q->where('subject_label', 'like', $like)
                      ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $like));
                });
            })
            ->latest()
            ->latest('id')
            ->paginate(6);

        return response()->json($logs->toArray() + [
            'summary' => [
                'allLogs'   => AdminLog::count(),
                'todayLogs' => AdminLog::where('created_at', '>=', now()->startOfDay())->count(),
                'weekLogs'  => AdminLog::where('created_at', '>=', now()->subDays(7))->count(),
            ],
        ]);
    }
}