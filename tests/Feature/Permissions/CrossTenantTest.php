<?php

namespace Tests\Feature\Permissions;

use App\Models\Child;
use App\Models\Classroom;
use App\Models\Notification;
use App\Models\Teacher;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\Scenario;
use Tests\TestCase;

// One account must never read or change what belongs to another account of the same role
class CrossTenantTest extends TestCase
{
    use RefreshDatabase, Scenario;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-10 10:00:00');
    }

    private function assertRefused($response): void
    {
        $this->assertContains($response->status(), [403, 404], "Expected a refusal, got {$response->status()}");
    }

    public function test_a_parent_cannot_change_or_delete_another_parents_child(): void
    {
        $other = $this->makeChild($this->makeUser('parent'));
        Sanctum::actingAs($this->makeUser('parent'));

        $this->assertRefused($this->putJson("/api/parent/children/{$other->id}", [
            'name' => 'Hacked', 'birth_date' => '2023-01-01',
        ]));
        $this->assertRefused($this->deleteJson("/api/parent/children/{$other->id}"));
        $this->assertRefused($this->deleteJson("/api/parent/children/{$other->id}/photo"));

        $this->assertNotSame('Hacked', $other->fresh()->name);
        $this->assertNotNull(Child::find($other->id));
    }

    public function test_a_parent_cannot_read_another_childs_report(): void
    {
        $other = $this->makeChild($this->makeUser('parent'));
        Sanctum::actingAs($this->makeUser('parent'));

        $this->assertRefused($this->getJson("/api/parent/children/{$other->id}/report"));
    }

    public function test_a_parent_cannot_open_another_parents_receipt(): void
    {
        $booking = $this->makeBooking('paid');
        $payment = $this->makePaidPayment($booking);
        Sanctum::actingAs($this->makeUser('parent'));

        $this->assertRefused($this->getJson("/api/parent/payments/{$payment->id}/receipt"));
    }

    public function test_a_parent_cannot_start_a_payment_for_another_parents_booking(): void
    {
        $booking = $this->makeBooking('accepted');
        Sanctum::actingAs($this->makeUser('parent'));

        $this->assertRefused($this->postJson("/api/parent/bookings/{$booking->id}/checkout"));
    }

    public function test_a_parent_cannot_review_another_parents_booking(): void
    {
        $booking = $this->makeBooking('completed');
        Sanctum::actingAs($this->makeUser('parent'));

        $this->assertRefused($this->postJson("/api/parent/bookings/{$booking->id}/review", ['stars' => 5, 'comment' => 'x']));
    }

    public function test_a_user_cannot_mark_another_users_notification_read(): void
    {
        $owner = $this->makeUser('parent');
        $note = Notification::create(['user_id' => $owner->id, 'type' => 'x', 'title' => 'T', 'body' => 'B']);
        Sanctum::actingAs($this->makeUser('parent'));

        $this->assertRefused($this->patchJson("/api/parent/notifications/{$note->id}/read"));

        $this->assertNull($note->fresh()->read_at);
    }

    public function test_an_owner_cannot_change_or_delete_another_nurserys_classroom(): void
    {
        $theirs = $this->makeClassroom($this->makeNursery());
        Sanctum::actingAs($this->makeNursery()->owner);

        $this->assertRefused($this->putJson("/api/owner/classrooms/{$theirs->id}", ['name' => 'Hacked', 'capacity' => 1]));
        $this->assertRefused($this->deleteJson("/api/owner/classrooms/{$theirs->id}"));

        $this->assertNotSame('Hacked', $theirs->fresh()->name);
        $this->assertNotNull(Classroom::find($theirs->id));
    }

    public function test_an_owner_cannot_manage_another_nurserys_teacher(): void
    {
        $nursery = $this->makeNursery();
        $teacher = $this->makeTeacher($nursery);
        $teacherId = Teacher::where('user_id', $teacher->id)->value('id');
        Sanctum::actingAs($this->makeNursery()->owner);

        $this->assertRefused($this->getJson("/api/owner/teachers/{$teacherId}"));
        $this->assertRefused($this->patchJson("/api/owner/teachers/{$teacherId}", ['specialization' => 'Hacked']));
        $this->assertRefused($this->postJson("/api/owner/teachers/{$teacherId}/deactivate"));
        $this->assertRefused($this->postJson("/api/owner/teachers/{$teacherId}/reset-password"));
        $this->assertRefused($this->patchJson("/api/owner/teachers/{$teacherId}/classroom", ['classroom_id' => null]));

        $this->assertSame('active', Teacher::find($teacherId)->status);
    }

    public function test_a_teacher_cannot_mark_a_child_of_another_class(): void
    {
        $nursery = $this->makeNursery();
        $mine = $this->makeClassroom($nursery);
        $theirs = $this->makeClassroom($nursery);
        $teacher = $this->makeTeacher($nursery, $mine);
        $booking = $this->makeBooking('paid', ['nursery' => $nursery, 'classroom_id' => $theirs->id, 'start_date' => '2026-12-10']);
        Sanctum::actingAs($teacher);

        $this->postJson("/api/teacher/attendance/{$booking->child_id}/check-in")->assertNotFound();
    }

    public function test_a_teacher_can_mark_a_child_of_their_own_class(): void
    {
        $nursery = $this->makeNursery();
        $room = $this->makeClassroom($nursery);
        $teacher = $this->makeTeacher($nursery, $room);
        $booking = $this->makeBooking('paid', ['nursery' => $nursery, 'classroom_id' => $room->id, 'start_date' => '2026-12-10']);
        Sanctum::actingAs($teacher);

        $this->postJson("/api/teacher/attendance/{$booking->child_id}/check-in")->assertOk();
    }
}
