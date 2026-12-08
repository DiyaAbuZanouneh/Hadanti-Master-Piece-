<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Notification;
use App\Services\DailyReport;
use Illuminate\Console\Command;

class SendDailySummaries extends Command
{
    protected $signature = 'reports:daily-summary';

    protected $description = "Send each parent a summary of their child's day";

    // The summary is written in Arabic, the same words the report page uses
    private const MEALS = ['all' => 'أكل كله', 'some' => 'أكل شوي', 'none' => 'ما أكل'];

    private const MOODS = ['happy' => 'مبسوط', 'calm' => 'هادي', 'tired' => 'تعبان', 'fussy' => 'متضايق'];

    private const ALERTS = ['fever' => 'حرارة', 'fall' => 'وقعة', 'other' => 'غير ذلك'];

    public function handle(DailyReport $daily): int
    {
        $date = today('Asia/Amman')->toDateString();
        $sent = 0;

        foreach (Attendance::with('child')->whereDate('date', $date)->get() as $attendance) {
            $child = $attendance->child;

            // The link is the same for one child and day, so it also stops a second summary
            $link = "/parent/report?child={$child->id}&date={$date}";

            $already = Notification::where('user_id', $child->parent_id)
                ->where('type', 'daily_summary')
                ->where('link', $link)
                ->exists();

            if ($already) {
                continue;
            }

            $exceptions = $child->reportExceptions()->whereDate('date', $date)->oldest()->get();
            $report = $daily->merged($attendance, $exceptions, $date);
            $activities = $daily->doneActivities($attendance, $date);

            // Nothing written yet: a later run tries again
            if (! $report && $activities->isEmpty()) {
                continue;
            }

            $body = $this->text($child->name, $attendance, $report, $activities->pluck('title')->implode('، '));

            foreach ($exceptions->where('type', 'health') as $alert) {
                $body .= "\nتنبيه صحي: " . implode(' - ', array_filter([self::ALERTS[$alert->value] ?? null, $alert->text]));
            }

            Notification::create([
                'user_id' => $child->parent_id,
                'type'    => 'daily_summary',
                'title'   => 'Daily summary',
                'body'    => $body,
                'link'    => $link,
            ]);

            $sent++;
        }

        $this->info("Sent: {$sent}");

        return self::SUCCESS;
    }

    private function text(string $name, Attendance $attendance, ?array $report, string $activities): string
    {
        $time = fn (?string $value) => $value ? substr($value, 0, 5) : null;
        // Keeps a time range left to right inside Arabic text
        $range = fn (string $from, ?string $to) => "\u{2066}{$from}" . ($to ? " - {$to}" : '') . "\u{2069}";

        $nap = null;

        if ($report) {
            $nap = match (true) {
                $report['nap_skipped'] => 'ما نام',
                (bool) $report['nap_from'] => $range($time($report['nap_from']), $time($report['nap_to'])),
                default => null,
            };
        }

        $lines = [
            'الحضور'          => $range($time($attendance->check_in) ?? '', $time($attendance->check_out)),
            'الفطور'          => self::MEALS[$report['breakfast'] ?? ''] ?? null,
            'الغداء'          => self::MEALS[$report['lunch'] ?? ''] ?? null,
            'القيلولة'        => $nap,
            'المزاج'          => self::MOODS[$report['mood'] ?? ''] ?? null,
            'الأنشطة'         => $activities,
            'عن الأنشطة'      => $report['activities_text'] ?? null,
            'ملاحظة عامة'     => $report['general_note'] ?? null,
            'ملاحظة عن الطفل' => $report['child_note'] ?? null,
        ];

        return collect($lines)
            ->filter()
            ->map(fn (string $value, string $label) => "{$label}: {$value}")
            ->prepend($name)
            ->implode("\n");
    }
}
