<?php

namespace Tests\Feature\Content;

use App\Models\Notification;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\Support\Scenario;
use Tests\TestCase;

class TeacherNotificationsTest extends TestCase
{
    use RefreshDatabase, Scenario;

    public function test_a_teacher_is_told_when_the_admin_answers(): void
    {
        Mail::fake();
        $teacher = $this->makeTeacher($this->makeNursery());
        $ticket = Ticket::create(['user_id' => $teacher->id, 'type' => 'complaint', 'description' => 'Noisy', 'status' => 'open']);

        Sanctum::actingAs($this->makeUser('admin'));
        $this->patchJson("/api/admin/tickets/{$ticket->id}", ['status' => 'closed', 'admin_note' => 'Handled'])->assertOk();

        Sanctum::actingAs($teacher);
        $this->getJson('/api/teacher/notifications')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'ticket_replied')
            ->assertJsonPath('data.0.link', '/teacher/support');
    }

    public function test_a_teacher_is_told_once_about_a_new_class(): void
    {
        $owner = $this->makeUser('owner');
        $nursery = $this->makeNursery($owner);
        $teacher = $this->makeTeacher($nursery);
        $room = $this->makeClassroom($nursery);

        Sanctum::actingAs($owner);
        $url = "/api/owner/teachers/{$teacher->teacher->id}/classroom";
        $this->patchJson($url, ['classroom_id' => $room->id])->assertOk();
        $this->patchJson($url, ['classroom_id' => $room->id])->assertOk();
        $this->patchJson($url, ['classroom_id' => null])->assertOk();

        $told = Notification::where('user_id', $teacher->id)->where('type', 'classroom_assigned')->get();
        $this->assertCount(1, $told);
        $this->assertSame($room->name, $told->first()->body);
    }

    public function test_a_teacher_reads_only_their_own_notifications(): void
    {
        $nursery = $this->makeNursery();
        $teacher = $this->makeTeacher($nursery);
        $other = $this->makeTeacher($nursery);
        $theirs = Notification::create(['user_id' => $other->id, 'type' => 'classroom_assigned', 'title' => 'x', 'body' => 'x', 'link' => '/teacher']);

        Sanctum::actingAs($teacher);
        $this->getJson('/api/teacher/notifications/unread-count')->assertOk()->assertJsonPath('count', 0);
        $this->patchJson("/api/teacher/notifications/{$theirs->id}/read")->assertNotFound();
    }
}
