<?php

namespace App\Services;

use Anthropic\Client;
use App\Models\Activity;
use App\Models\AiRequest;
use App\Models\Classroom;
use Illuminate\Support\Collection;
use RuntimeException;

// Asks Claude for activity ideas. Only the class age and the form are sent, never anything about a child.
class ActivityGenerator
{
    // How many activities each kind of request asks for
    public const COUNTS = ['single' => 1, 'day' => 3, 'week' => 10];

    // Fills the request with the prompt and the answer, and saves the new activities
    public function generate(AiRequest $request, Classroom $classroom): Collection
    {
        $used = $this->usedLately($classroom);
        $prompt = $this->prompt($request, $classroom, $used);
        $request->update(['prompt' => $prompt]);

        $text = $this->ask($prompt);
        $request->update(['response' => $text]);

        $taken = $used->map(fn (string $title) => $this->normalize($title))->all();
        $saved = collect();

        foreach (json_decode($text, true, flags: JSON_THROW_ON_ERROR)['activities'] ?? [] as $idea) {
            $key = $this->normalize($idea['title']);

            // The model is told not to repeat, and this makes sure of it
            if (in_array($key, $taken, true) || $saved->count() >= self::COUNTS[$request->scope]) {
                continue;
            }

            $taken[] = $key;

            $saved->push($request->activities()->create([
                'classroom_id' => $classroom->id,
                'title'        => mb_substr($idea['title'], 0, 200),
                'duration'     => max(1, min((int) $idea['duration'], 600)),
                'skill'        => mb_substr($idea['skill'], 0, 100),
                'place'        => mb_substr($idea['place'], 0, 100),
                'materials'    => $idea['materials'],
                'steps'        => $idea['steps'],
                'status'       => 'planned',
            ]));
        }

        if ($saved->isEmpty()) {
            throw new RuntimeException('The answer had no new activities');
        }

        return $saved;
    }

    private function ask(string $prompt): string
    {
        $client = new Client(
            apiKey: config('services.anthropic.key'),
            requestOptions: ['maxRetries' => 1],
        );

        $message = $client->messages->create(
            model: config('services.anthropic.model'),
            maxTokens: 16000,
            system: 'You plan activities for nursery teachers. Every activity must be safe for the given age: '
                . 'no plastic bags, no small parts or food that can be swallowed or choked on, no sharp or hot items, '
                . 'no running where children can collide with furniture. Use simple materials a nursery has.',
            messages: [['role' => 'user', 'content' => $prompt]],
            outputConfig: [
                'effort' => 'low',
                'format' => ['type' => 'json_schema', 'schema' => $this->schema()],
            ],
        );

        if ($message->stopReason !== 'end_turn') {
            throw new RuntimeException("The answer is not complete: {$message->stopReason}");
        }

        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                return $block->text;
            }
        }

        throw new RuntimeException('The answer has no text');
    }

    // Titles scheduled or done in this class in the last three days, or already scheduled ahead
    private function usedLately(Classroom $classroom): Collection
    {
        $since = today('Asia/Amman')->subDays(3);

        return Activity::where('classroom_id', $classroom->id)
            ->where('status', '!=', 'skipped')
            ->where(fn ($query) => $query
                ->whereDate('scheduled_date', '>=', $since->toDateString())
                ->orWhere('done_at', '>=', $since->copy()->utc()))
            ->pluck('title')
            ->unique()
            ->values();
    }

    private function prompt(AiRequest $request, Classroom $classroom, Collection $used): string
    {
        $params = $request->params;
        $group = $classroom->ageGroup;

        $rated = fn (string $rating) => Activity::where('classroom_id', $classroom->id)
            ->where('rating', $rating)
            ->latest('done_at')
            ->limit(10)
            ->pluck('title');

        $lines = [
            'Suggest exactly ' . self::COUNTS[$request->scope] . ' different activities'
                . ($request->scope === 'week' ? ' for one school week (two a day).' : '.'),
            "Children's age: {$group->min_months} to {$group->max_months} months.",
            'Write every text value in ' . ($params['lang'] === 'en' ? 'English' : 'simple Arabic') . '.',
            'Give each activity 3 to 5 short steps.',
        ];

        $wishes = [
            'duration'  => 'Minutes per activity',
            'place'     => 'Place',
            'skill'     => 'Skill to develop',
            'materials' => 'Materials available',
            'note'      => 'Teacher note',
        ];

        foreach ($wishes as $key => $label) {
            if (! empty($params[$key])) {
                $lines[] = "{$label}: {$params[$key]}";
            }
        }

        $lists = [
            'Used in the last three days, do not repeat these or anything close to them' => $used,
            'The class liked these, similar ideas are welcome' => $rated('liked'),
            'The class did not like these, avoid this kind' => $rated('disliked'),
        ];

        foreach ($lists as $label => $titles) {
            if ($titles->isNotEmpty()) {
                $lines[] = "{$label}: " . $titles->implode(' | ');
            }
        }

        return implode("\n", $lines);
    }

    // Ignores the differences that do not make a title new: case, spaces, Arabic marks and letter forms
    private function normalize(string $title): string
    {
        $title = preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', mb_strtolower($title));
        $title = str_replace(['أ', 'إ', 'آ', 'ة', 'ى'], ['ا', 'ا', 'ا', 'ه', 'ي'], $title);

        return trim(preg_replace('/\s+/u', ' ', $title));
    }

    private function schema(): array
    {
        $text = ['type' => 'string'];
        $list = ['type' => 'array', 'items' => $text];

        $activity = [
            'type'       => 'object',
            'properties' => [
                'title'     => $text,
                'duration'  => ['type' => 'integer'],
                'skill'     => $text,
                'place'     => $text,
                'materials' => $list,
                'steps'     => $list,
            ],
            'required'             => ['title', 'duration', 'skill', 'place', 'materials', 'steps'],
            'additionalProperties' => false,
        ];

        return [
            'type'                 => 'object',
            'properties'           => ['activities' => ['type' => 'array', 'items' => $activity]],
            'required'             => ['activities'],
            'additionalProperties' => false,
        ];
    }
}
