<?php

namespace App\Http\Controllers\Api\Parents;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\ClassDailyReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ReportController extends Controller
{
    public function show(Request $request, int $child): JsonResponse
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
            'report'     => $attendance ? $this->merged($attendance, $exceptions, $date) : null,
            'activities' => $attendance ? $this->doneActivities($attendance, $date) : [],
            'alerts'     => $exceptions->where('type', 'health')->values()->map(fn ($alert) => [
                'kind' => $alert->value,
                'text' => $alert->text,
                'time' => $alert->created_at->timezone('Asia/Amman')->format('H:i'),
            ]),
        ]);
    }

    // What the class actually did that day; steps and ratings stay with the teacher
    private function doneActivities(Attendance $attendance, string $date): Collection
    {
        return Activity::where('classroom_id', $attendance->classroom_id)
            ->where('status', 'done')
            ->whereDate('scheduled_date', $date)
            ->orderBy('done_at')
            ->get(['title', 'skill', 'duration']);
    }

    // The class report, with the child's own values on top of it
    private function merged(Attendance $attendance, Collection $exceptions, string $date): ?array
    {
        $report = ClassDailyReport::where('classroom_id', $attendance->classroom_id)
            ->whereDate('date', $date)
            ->first();

        if (! $report) {
            return null;
        }

        $own = $exceptions->keyBy('type');
        $nap = $own->get('nap')?->value;

        $from = $report->nap_from;
        $to = $report->nap_to;

        if ($nap) {
            [$from, $to] = $nap === 'none' ? [null, null] : explode('-', $nap);
        }

        return [
            'breakfast'       => $own->get('breakfast')?->value ?? $report->breakfast,
            'lunch'           => $own->get('lunch')?->value ?? $report->lunch,
            'mood'            => $own->get('mood')?->value ?? $report->mood,
            'nap_from'        => $from,
            'nap_to'          => $to,
            'nap_skipped'     => $nap === 'none',
            'activities_text' => $report->activities_text,
            'general_note'    => $report->general_note,
            'child_note'      => $own->get('other')?->text,
        ];
    }
}