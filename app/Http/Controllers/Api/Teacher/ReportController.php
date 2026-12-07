<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\ClassDailyReport;
use App\Models\Classroom;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $classroom = $request->user()->teacher?->classroom;

        return response()->json([
            'classroom' => $classroom?->only('id', 'name'),
            'date'      => $this->date(),
            'report'    => $classroom ? $this->todayReport($classroom) : null,
            'children'  => $classroom ? $this->presentChildren($classroom) : [],
        ]);
    }

    public function save(Request $request): JsonResponse
    {
        $teacher = $request->user()->teacher;
        $classroom = $teacher?->classroom;

        if (! $classroom) {
            return response()->json(['message' => 'You are not assigned to a classroom'], 409);
        }

        $meal = ['nullable', 'in:all,some,none'];

        $data = $request->validate([
            'breakfast'       => $meal,
            'lunch'           => $meal,
            'nap_from'        => ['nullable', 'date_format:H:i', 'required_with:nap_to'],
            'nap_to'          => [
                'nullable', 'date_format:H:i',
                Rule::when($request->filled('nap_from'), ['after:nap_from']),
            ],
            'mood'            => ['nullable', 'in:happy,calm,tired,fussy'],
            'activities_text' => ['nullable', 'string', 'max:2000'],
            'general_note'    => ['nullable', 'string', 'max:2000'],
        ]);

        $report = $this->todayReport($classroom)
            ?? new ClassDailyReport(['classroom_id' => $classroom->id, 'date' => $this->date()]);

        $report->fill($data + ['teacher_id' => $teacher->id])->save();

        return response()->json([
            'message' => 'Report saved',
            'report'  => $report,
        ]);
    }

    // Stores only what differs for one child; an empty field means "same as the class"
    public function saveChild(Request $request, Child $child): JsonResponse
    {
        $teacher = $request->user()->teacher;
        $classroom = $teacher?->classroom;

        // Only a child marked present in this class today
        abort_unless($classroom && $classroom->attendances()
            ->where('child_id', $child->id)
            ->whereDate('date', $this->date())
            ->exists(), 404);

        $report = $this->todayReport($classroom);

        if (! $report) {
            return response()->json([
                'message' => 'Save the class report first',
                'code'    => 'report_missing',
            ], 409);
        }

        $meal = ['nullable', 'in:all,some,none'];

        $data = $request->validate([
            'breakfast'   => $meal,
            'lunch'       => $meal,
            'mood'        => ['nullable', 'in:happy,calm,tired,fussy'],
            'nap_skipped' => ['boolean'],
            'nap_from'    => ['nullable', 'date_format:H:i', 'required_with:nap_to'],
            'nap_to'      => [
                'nullable', 'date_format:H:i', 'required_with:nap_from',
                Rule::when($request->filled('nap_from'), ['after:nap_from']),
            ],
            'note'        => ['nullable', 'string', 'max:2000'],
        ]);

        $nap = empty($data['nap_from']) ? null : "{$data['nap_from']}-{$data['nap_to']}";

        $values = [
            'breakfast' => $data['breakfast'] ?? null,
            'lunch'     => $data['lunch'] ?? null,
            'mood'      => $data['mood'] ?? null,
            'nap'       => $request->boolean('nap_skipped') ? 'none' : $nap,
            'other'     => $data['note'] ?? null,
        ];

        DB::transaction(function () use ($child, $teacher, $report, $values) {
            // Replace today's differences; other types (health) are left alone
            $child->reportExceptions()
                ->whereDate('date', $this->date())
                ->whereIn('type', array_keys($values))
                ->delete();

            foreach (array_filter($values) as $type => $value) {
                $child->reportExceptions()->create([
                    'report_id'  => $report->id,
                    'teacher_id' => $teacher->id,
                    'date'       => $this->date(),
                    'type'       => $type,
                    $type === 'other' ? 'text' : 'value' => $value,
                ]);
            }
        });

        return $this->show($request);
    }

    private function presentChildren(Classroom $classroom): Collection
    {
        return $classroom->attendances()
            ->whereDate('date', $this->date())
            ->with([
                'child:id,name',
                'child.reportExceptions' => fn ($query) => $query->whereDate('date', $this->date()),
            ])
            ->get()
            ->pluck('child')
            ->sortBy('name')
            ->values();
    }

    private function todayReport(Classroom $classroom): ?ClassDailyReport
    {
        return $classroom->dailyReports()->whereDate('date', $this->date())->first();
    }

    private function date(): string
    {
        return today('Asia/Amman')->toDateString();
    }
}