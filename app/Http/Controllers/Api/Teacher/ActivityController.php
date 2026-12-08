<?php

namespace App\Http\Controllers\Api\Teacher;

use Anthropic\Core\Exceptions\RateLimitException;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\AiRequest;
use App\Models\Teacher;
use App\Services\ActivityGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class ActivityController extends Controller
{
    // Protects the paid balance
    private const DAILY_LIMIT = 10;

    public function index(Request $request): JsonResponse
    {
        $teacher = $request->user()->teacher;
        $classroom = $teacher?->classroom;

        if (! $classroom) {
            return response()->json(['classroom' => null]);
        }

        $activities = fn () => Activity::where('classroom_id', $classroom->id);

        return response()->json([
            'classroom'   => $classroom->only('id', 'name'),
            'remaining'   => max(0, self::DAILY_LIMIT - $this->usedToday($teacher)),
            'today'       => today('Asia/Amman')->toDateString(),
            'suggestions' => $activities()->where('status', 'planned')->whereNull('scheduled_date')
                ->latest('id')->limit(30)->get(),
            'scheduled'   => $activities()->where('status', 'planned')->whereNotNull('scheduled_date')
                ->orderBy('scheduled_date')->orderBy('scheduled_time')->get(),
            'history'     => $activities()->whereIn('status', ['done', 'skipped'])
                ->latest('updated_at')->limit(30)->get(),
        ]);
    }

    public function generate(Request $request, ActivityGenerator $generator): JsonResponse
    {
        $data = $request->validate([
            'scope'     => ['required', 'in:single,day,week'],
            'lang'      => ['required', 'in:ar,en'],
            'duration'  => ['nullable', 'integer', 'between:5,120'],
            'place'     => ['nullable', 'in:classroom,outdoor'],
            'skill'     => ['nullable', 'in:motor,language,cognitive,social,art'],
            'materials' => ['nullable', 'string', 'max:300'],
            'note'      => ['nullable', 'string', 'max:300'],
        ]);

        $teacher = $request->user()->teacher;
        $classroom = $teacher?->classroom;

        abort_unless($classroom, 404);

        // The lock stops two clicks from passing the limit together
        $record = DB::transaction(function () use ($teacher, $classroom, $data) {
            Teacher::whereKey($teacher->id)->lockForUpdate()->first();

            if ($this->usedToday($teacher) >= self::DAILY_LIMIT) {
                return null;
            }

            return AiRequest::create([
                'teacher_id'   => $teacher->id,
                'classroom_id' => $classroom->id,
                'scope'        => $data['scope'],
                'params'       => collect($data)->except('scope')->all(),
                'status'       => 'pending',
            ]);
        });

        if (! $record) {
            return $this->refuse('daily_limit', 'The daily limit is reached', 429);
        }

        // A week of activities takes longer than PHP usually allows
        set_time_limit(180);

        try {
            $activities = $generator->generate($record, $classroom);
        } catch (Throwable $e) {
            report($e);
            $record->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 2000)]);

            return $e instanceof RateLimitException
                ? $this->refuse('busy', 'The AI service is busy', 503)
                : $this->refuse('generation_failed', 'The activities could not be generated', 502);
        }

        $record->update(['status' => 'success']);

        return response()->json(['count' => $activities->count()], 201);
    }

    public function schedule(Request $request, Activity $activity): JsonResponse
    {
        $this->authorizeActivity($request, $activity);

        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . today('Asia/Amman')->toDateString()],
            'time' => ['nullable', 'date_format:H:i'],
        ]);

        if ($activity->status !== 'planned') {
            return $this->refuse('not_planned', 'This activity cannot be scheduled', 409);
        }

        $activity->update(['scheduled_date' => $data['date'], 'scheduled_time' => $data['time'] ?? null]);

        return response()->json(['activity' => $activity]);
    }

    public function status(Request $request, Activity $activity): JsonResponse
    {
        $this->authorizeActivity($request, $activity);

        $data = $request->validate(['status' => ['required', 'in:done,skipped']]);

        if ($activity->status !== 'planned') {
            return $this->refuse('not_planned', 'This activity is already closed', 409);
        }

        $done = $data['status'] === 'done';

        $activity->update([
            'status'         => $data['status'],
            'done_at'        => $done ? now() : null,
            // A done activity always has a day, so the parent report can find it
            'scheduled_date' => $done ? today('Asia/Amman')->toDateString() : $activity->scheduled_date,
        ]);

        return response()->json(['activity' => $activity]);
    }

    public function rating(Request $request, Activity $activity): JsonResponse
    {
        $this->authorizeActivity($request, $activity);

        $data = $request->validate(['rating' => ['required', 'in:liked,neutral,disliked']]);

        if ($activity->status !== 'done') {
            return $this->refuse('not_done', 'Only a done activity can be rated', 409);
        }

        $activity->update($data);

        return response()->json(['activity' => $activity]);
    }

    // A teacher only touches the activities of their own class
    private function authorizeActivity(Request $request, Activity $activity): void
    {
        abort_unless($activity->classroom_id === $request->user()->teacher?->classroom?->id, 404);
    }

    // Failed requests do not count
    private function usedToday(Teacher $teacher): int
    {
        return AiRequest::where('teacher_id', $teacher->id)
            ->where('status', '!=', 'failed')
            ->where('created_at', '>=', today('Asia/Amman')->utc())
            ->count();
    }

    private function refuse(string $code, string $message, int $status): JsonResponse
    {
        return response()->json(['message' => $message, 'code' => $code], $status);
    }
}
