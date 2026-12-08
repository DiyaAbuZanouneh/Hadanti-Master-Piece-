<?php

namespace App\Http\Controllers\Api\Parents;

use App\Http\Controllers\Controller;
use App\Services\DailyReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function show(Request $request, int $child, DailyReport $daily): JsonResponse
    {
        $today = today('Asia/Amman')->toDateString();

        $data = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:' . $today],
        ]);

        $date = $data['date'] ?? $today;

        // Another parent's child gives 404
        $record = $request->user()->children()->findOrFail($child);

        $attendance = $record->attendances()->whereDate('date', $date)->first();
        $exceptions = $record->reportExceptions()->whereDate('date', $date)->oldest()->get();

        return response()->json([
            'date'       => $date,
            'attendance' => $attendance?->only('check_in', 'check_out'),
            'report'     => $attendance ? $daily->merged($attendance, $exceptions, $date) : null,
            'activities' => $attendance ? $daily->doneActivities($attendance, $date) : [],
            'alerts'     => $exceptions->where('type', 'health')->values()->map(fn ($alert) => [
                'kind' => $alert->value,
                'text' => $alert->text,
                'time' => $alert->created_at->timezone('Asia/Amman')->format('H:i'),
            ]),
        ]);
    }
}
