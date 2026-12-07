<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ClassDailyReport;
use App\Models\Classroom;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

    private function todayReport(Classroom $classroom): ?ClassDailyReport
    {
        return $classroom->dailyReports()->whereDate('date', $this->date())->first();
    }

    private function date(): string
    {
        return today('Asia/Amman')->toDateString();
    }
}