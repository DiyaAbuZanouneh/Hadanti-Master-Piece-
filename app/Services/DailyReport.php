<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Attendance;
use App\Models\ClassDailyReport;
use Illuminate\Support\Collection;

// One child's day, shared by the parent's report page and the afternoon summary
class DailyReport
{
    // The class report, with the child's own values on top of it
    public function merged(Attendance $attendance, Collection $exceptions, string $date): ?array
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

    // What the class actually did that day; steps and ratings stay with the teacher
    public function doneActivities(Attendance $attendance, string $date): Collection
    {
        return Activity::where('classroom_id', $attendance->classroom_id)
            ->where('status', 'done')
            ->whereDate('scheduled_date', $date)
            ->orderBy('done_at')
            ->get(['title', 'skill', 'duration']);
    }
}
