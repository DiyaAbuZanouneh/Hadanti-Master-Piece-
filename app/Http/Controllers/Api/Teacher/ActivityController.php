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

    // Planned activities one classroom can hold
    private const MAX_PLANNED = 100;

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

    // An activity the teacher wrote herself; it counts nothing against the AI limit
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->manualRules() + [
            'placement' => ['required', 'in:suggestion,scheduled,done'],
            'date'      => ['required_if:placement,scheduled', 'nullable', 'date_format:Y-m-d', 'after_or_equal:' . today('Asia/Amman')->toDateString()],
            'time'      => ['nullable', 'date_format:H:i'],
        ]);

        $classroom = $request->user()->teacher?->classroom;

        abort_unless($classroom, 404);

        $planned = Activity::where('classroom_id', $classroom->id)->where('status', 'planned');

        if ($data['placement'] !== 'done' && $planned->count() >= self::MAX_PLANNED) {
            return $this->refuse('too_many', 'Too many planned activities', 409);
        }

        $today = today('Asia/Amman')->toDateString();

        $activity = $classroom->activities()->create($this->manualFields($data) + match ($data['placement']) {
            'scheduled' => ['scheduled_date' => $data['date'], 'scheduled_time' => $data['time'] ?? null],
            // A done activity always has a day, so the parent report can find it
            'done'      => ['status' => 'done', 'done_at' => now(), 'scheduled_date' => $today],
            default     => [],
        });

        return response()->json(['activity' => $activity], 201);
    }

    // Only a planned activity changes; a done one stays as the parent saw it
    public function update(Request $request, Activity $activity): JsonResponse
    {
        $this->authorizeActivity($request, $activity);

        $data = $request->validate($this->manualRules());

        $changed = Activity::whereKey($activity->id)
            ->where('status', 'planned')
            ->update($this->manualFields($data, true) + ['updated_at' => now()]);

        if (! $changed) {
            return $this->refuse('not_planned', 'This activity cannot be edited', 409);
        }

        return response()->json(['activity' => $activity->fresh()]);
    }

    public function destroy(Request $request, Activity $activity): JsonResponse
    {
        $this->authorizeActivity($request, $activity);

        $deleted = Activity::whereKey($activity->id)->where('status', 'planned')->delete();

        if (! $deleted) {
            return $this->refuse('not_planned', 'Only a planned activity can be deleted', 409);
        }

        return response()->json(['message' => 'Activity deleted']);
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

    private function manualRules(): array
    {
        return [
            'title'       => ['required', 'string', 'max:200'],
            'duration'    => ['required', 'integer', 'between:5,120'],
            'skill'       => ['nullable', 'in:motor,language,cognitive,social,art'],
            'place'       => ['nullable', 'in:classroom,outdoor'],
            'materials'   => ['nullable', 'array', 'max:10'],
            'materials.*' => ['string', 'max:100'],
            'steps'       => ['required', 'array', 'min:1', 'max:8'],
            'steps.*'     => ['string', 'max:300'],
        ];
    }

    // A query update skips the model casts, so the lists are encoded by hand there
    private function manualFields(array $data, bool $encode = false): array
    {
        $materials = array_values($data['materials'] ?? []);
        $steps = array_values($data['steps']);

        return [
            'title'     => $data['title'],
            'duration'  => $data['duration'],
            'skill'     => $data['skill'] ?? null,
            'place'     => $data['place'] ?? null,
            'materials' => $encode ? json_encode($materials, JSON_UNESCAPED_UNICODE) : $materials,
            'steps'     => $encode ? json_encode($steps, JSON_UNESCAPED_UNICODE) : $steps,
        ];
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
