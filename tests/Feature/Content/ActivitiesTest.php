<?php

namespace Tests\Feature\Content;

use App\Models\Activity;
use App\Models\AiRequest;
use App\Services\ActivityGenerator;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Mockery\MockInterface;
use Tests\Support\Scenario;
use Tests\TestCase;

class ActivitiesTest extends TestCase
{
    use RefreshDatabase, Scenario;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-10 10:00:00');
    }

    // A teacher with a classroom, signed in
    private function teacher(): array
    {
        $nursery = $this->makeNursery();
        $room = $this->makeClassroom($nursery);
        $user = $this->makeTeacher($nursery, $room);
        Sanctum::actingAs($user);

        return [$user, $room];
    }

    private function manual(array $overrides = []): array
    {
        return $overrides + [
            'title' => 'Finger painting', 'duration' => 20, 'skill' => 'art', 'place' => 'classroom',
            'materials' => ['paper', 'paint'], 'steps' => ['Hand out paper', 'Paint'],
            'placement' => 'suggestion',
        ];
    }

    private function activity($room, array $overrides = []): Activity
    {
        return $room->activities()->create($overrides + [
            'title' => 'Story time', 'duration' => 15, 'materials' => ['book'], 'steps' => ['Read'], 'status' => 'planned',
        ]);
    }

    public function test_a_teacher_writes_an_activity_as_a_suggestion(): void
    {
        [, $room] = $this->teacher();

        $this->postJson('/api/teacher/activities', $this->manual())->assertCreated();

        $activity = Activity::first();
        $this->assertSame($room->id, $activity->classroom_id);
        $this->assertSame('planned', $activity->status);
        $this->assertNull($activity->scheduled_date);
        $this->assertSame(['paper', 'paint'], $activity->materials);
        $this->assertSame(['Hand out paper', 'Paint'], $activity->steps);
    }

    public function test_a_scheduled_activity_needs_a_date_that_is_not_in_the_past(): void
    {
        $this->teacher();

        $this->postJson('/api/teacher/activities', $this->manual(['placement' => 'scheduled']))->assertStatus(422);
        $this->postJson('/api/teacher/activities', $this->manual(['placement' => 'scheduled', 'date' => '2026-12-01']))->assertStatus(422);
        $this->postJson('/api/teacher/activities', $this->manual(['placement' => 'scheduled', 'date' => '2026-12-12', 'time' => '09:30']))->assertCreated();

        $activity = Activity::first();
        $this->assertSame('2026-12-12', $activity->scheduled_date->toDateString());
        $this->assertSame('09:30:00', $activity->scheduled_time);
    }

    public function test_an_activity_written_as_done_gets_today_so_the_parent_report_finds_it(): void
    {
        $this->teacher();

        $this->postJson('/api/teacher/activities', $this->manual(['placement' => 'done']))->assertCreated();

        $activity = Activity::first();
        $this->assertSame('done', $activity->status);
        $this->assertSame('2026-12-10', $activity->scheduled_date->toDateString());
        $this->assertNotNull($activity->done_at);
    }

    public function test_the_activity_form_is_checked(): void
    {
        $this->teacher();

        $this->postJson('/api/teacher/activities', $this->manual(['title' => '']))->assertStatus(422);
        $this->postJson('/api/teacher/activities', $this->manual(['duration' => 2]))->assertStatus(422);
        $this->postJson('/api/teacher/activities', $this->manual(['duration' => 500]))->assertStatus(422);
        $this->postJson('/api/teacher/activities', $this->manual(['steps' => []]))->assertStatus(422);
        $this->postJson('/api/teacher/activities', $this->manual(['steps' => array_fill(0, 9, 'step')]))->assertStatus(422);
        $this->postJson('/api/teacher/activities', $this->manual(['skill' => 'cooking']))->assertStatus(422);
        $this->postJson('/api/teacher/activities', $this->manual(['placement' => 'later']))->assertStatus(422);

        $this->assertSame(0, Activity::count());
    }

    public function test_a_teacher_without_a_classroom_cannot_add_activities(): void
    {
        Sanctum::actingAs($this->makeTeacher($this->makeNursery()));

        $this->postJson('/api/teacher/activities', $this->manual())->assertNotFound();
    }

    public function test_a_classroom_holds_at_most_one_hundred_planned_activities_but_done_ones_still_fit(): void
    {
        [, $room] = $this->teacher();
        for ($i = 0; $i < 100; $i++) {
            $this->activity($room, ['title' => "A{$i}"]);
        }

        $this->postJson('/api/teacher/activities', $this->manual())->assertStatus(409)->assertJsonPath('code', 'too_many');
        $this->postJson('/api/teacher/activities', $this->manual(['placement' => 'done']))->assertCreated();
    }

    public function test_a_planned_activity_is_edited_and_a_done_one_is_not(): void
    {
        [, $room] = $this->teacher();
        $planned = $this->activity($room);
        $done = $this->activity($room, ['status' => 'done']);

        $this->putJson("/api/teacher/activities/{$planned->id}", $this->manual(['title' => 'Edited']))->assertOk();
        $this->assertSame('Edited', $planned->fresh()->title);
        $this->assertSame(['paper', 'paint'], $planned->fresh()->materials);

        $this->putJson("/api/teacher/activities/{$done->id}", $this->manual(['title' => 'Hacked']))
            ->assertStatus(409)->assertJsonPath('code', 'not_planned');
        $this->assertSame('Story time', $done->fresh()->title);
    }

    public function test_only_a_planned_activity_is_deleted(): void
    {
        [, $room] = $this->teacher();
        $planned = $this->activity($room);
        $done = $this->activity($room, ['status' => 'done']);

        $this->deleteJson("/api/teacher/activities/{$planned->id}")->assertOk();
        $this->deleteJson("/api/teacher/activities/{$done->id}")->assertStatus(409);

        $this->assertNull(Activity::find($planned->id));
        $this->assertNotNull(Activity::find($done->id));
    }

    public function test_an_activity_is_scheduled_then_marked_done_and_rated(): void
    {
        [, $room] = $this->teacher();
        $activity = $this->activity($room);

        $this->patchJson("/api/teacher/activities/{$activity->id}/schedule", ['date' => '2026-12-01'])->assertStatus(422);
        $this->patchJson("/api/teacher/activities/{$activity->id}/schedule", ['date' => '2026-12-15', 'time' => '10:00'])->assertOk();

        $this->patchJson("/api/teacher/activities/{$activity->id}/rating", ['rating' => 'liked'])
            ->assertStatus(409)->assertJsonPath('code', 'not_done');

        $this->patchJson("/api/teacher/activities/{$activity->id}/status", ['status' => 'done'])->assertOk();
        $activity->refresh();
        $this->assertSame('done', $activity->status);
        $this->assertSame('2026-12-10', $activity->scheduled_date->toDateString());

        $this->patchJson("/api/teacher/activities/{$activity->id}/rating", ['rating' => 'liked'])->assertOk();
        $this->patchJson("/api/teacher/activities/{$activity->id}/rating", ['rating' => 'amazing'])->assertStatus(422);

        $this->patchJson("/api/teacher/activities/{$activity->id}/status", ['status' => 'skipped'])->assertStatus(409);
        $this->patchJson("/api/teacher/activities/{$activity->id}/schedule", ['date' => '2026-12-20'])->assertStatus(409);
    }

    public function test_a_skipped_activity_has_no_done_time(): void
    {
        [, $room] = $this->teacher();
        $activity = $this->activity($room);

        $this->patchJson("/api/teacher/activities/{$activity->id}/status", ['status' => 'skipped'])->assertOk();

        $this->assertNull($activity->fresh()->done_at);
    }

    public function test_a_teacher_cannot_touch_the_activities_of_another_class(): void
    {
        $this->teacher();
        $foreign = $this->activity($this->makeClassroom($this->makeNursery()));

        $this->putJson("/api/teacher/activities/{$foreign->id}", $this->manual())->assertNotFound();
        $this->deleteJson("/api/teacher/activities/{$foreign->id}")->assertNotFound();
        $this->patchJson("/api/teacher/activities/{$foreign->id}/status", ['status' => 'done'])->assertNotFound();
        $this->patchJson("/api/teacher/activities/{$foreign->id}/schedule", ['date' => '2026-12-15'])->assertNotFound();
        $this->patchJson("/api/teacher/activities/{$foreign->id}/rating", ['rating' => 'liked'])->assertNotFound();

        $this->assertSame('planned', $foreign->fresh()->status);
    }

    public function test_the_list_splits_suggestions_scheduled_and_history_for_my_class_only(): void
    {
        [, $room] = $this->teacher();
        $this->activity($room, ['title' => 'Suggestion']);
        $this->activity($room, ['title' => 'Scheduled', 'scheduled_date' => '2026-12-12']);
        $this->activity($room, ['title' => 'Done', 'status' => 'done']);
        $this->activity($room, ['title' => 'Skipped', 'status' => 'skipped']);
        $this->activity($this->makeClassroom($this->makeNursery()), ['title' => 'Elsewhere']);

        $this->getJson('/api/teacher/activities')
            ->assertOk()
            ->assertJsonCount(1, 'suggestions')
            ->assertJsonCount(1, 'scheduled')
            ->assertJsonCount(2, 'history')
            ->assertJsonPath('remaining', 10);
    }

    public function test_the_ai_generator_runs_and_counts_against_the_daily_limit(): void
    {
        $this->mock(ActivityGenerator::class, function (MockInterface $mock) {
            $mock->shouldReceive('generate')->once()->andReturn(collect([1, 2, 3]));
        });
        $this->teacher();

        $this->postJson('/api/teacher/activities/generate', ['scope' => 'day', 'lang' => 'en'])
            ->assertCreated()
            ->assertJsonPath('count', 3);

        $this->assertSame('success', AiRequest::first()->status);
        $this->getJson('/api/teacher/activities')->assertJsonPath('remaining', 9);
    }

    public function test_the_tenth_request_of_the_day_is_the_last(): void
    {
        $this->mock(ActivityGenerator::class, function (MockInterface $mock) {
            $mock->shouldReceive('generate')->andReturn(collect());
        });
        [$user, $room] = $this->teacher();

        // Nine requests already made today (the route's own limit is per minute, so they are written directly)
        for ($i = 0; $i < 9; $i++) {
            AiRequest::create([
                'teacher_id' => $user->teacher->id, 'classroom_id' => $room->id,
                'scope' => 'single', 'params' => ['lang' => 'ar'], 'status' => 'success',
            ]);
        }

        $this->postJson('/api/teacher/activities/generate', ['scope' => 'single', 'lang' => 'ar'])->assertCreated();

        $this->postJson('/api/teacher/activities/generate', ['scope' => 'single', 'lang' => 'ar'])
            ->assertStatus(429)->assertJsonPath('code', 'daily_limit');

        $this->assertSame(10, AiRequest::where('teacher_id', $user->teacher->id)->count());
    }

    public function test_a_failed_generation_is_recorded_and_does_not_use_up_the_limit(): void
    {
        $this->mock(ActivityGenerator::class, function (MockInterface $mock) {
            $mock->shouldReceive('generate')->once()->andThrow(new \RuntimeException('boom'));
        });
        $this->teacher();

        $this->postJson('/api/teacher/activities/generate', ['scope' => 'single', 'lang' => 'en'])
            ->assertStatus(502)->assertJsonPath('code', 'generation_failed');

        $this->assertSame('failed', AiRequest::first()->status);
        $this->getJson('/api/teacher/activities')->assertJsonPath('remaining', 10);
    }

    public function test_the_generator_form_is_checked(): void
    {
        $this->teacher();

        $this->postJson('/api/teacher/activities/generate', ['scope' => 'month', 'lang' => 'en'])->assertStatus(422);
        $this->postJson('/api/teacher/activities/generate', ['scope' => 'day', 'lang' => 'fr'])->assertStatus(422);
        $this->postJson('/api/teacher/activities/generate', ['scope' => 'day', 'lang' => 'en', 'duration' => 1])->assertStatus(422);
    }
}
