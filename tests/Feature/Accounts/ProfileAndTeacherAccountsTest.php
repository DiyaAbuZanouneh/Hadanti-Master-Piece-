<?php

namespace Tests\Feature\Accounts;

use App\Models\Notification;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\Support\Scenario;
use Tests\TestCase;

class ProfileAndTeacherAccountsTest extends TestCase
{
    use RefreshDatabase, Scenario;

    // ---- profile ----

    public function test_a_user_changes_the_name_and_phone_but_not_the_email(): void
    {
        $user = $this->makeUser('parent');
        Sanctum::actingAs($user);

        $this->postJson('/api/profile', ['name' => 'New Name', 'phone' => '0799999999', 'email' => 'other@example.test'])->assertOk();

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame('0799999999', $user->phone);
        $this->assertNotSame('other@example.test', $user->email);
    }

    public function test_the_profile_refuses_a_bad_phone_and_a_missing_name(): void
    {
        Sanctum::actingAs($this->makeUser('parent'));

        $this->postJson('/api/profile', ['name' => 'X', 'phone' => 'abc'])->assertStatus(422);
        $this->postJson('/api/profile', ['phone' => '0799999999'])->assertStatus(422);
    }

    public function test_changing_the_password_needs_the_current_one_and_keeps_only_this_session(): void
    {
        $user = $this->makeUser('parent');
        $other = $user->createToken('other-device');
        $current = $user->createToken('this-device')->plainTextToken;

        $body = ['current_password' => 'password', 'password' => 'Brandnew1', 'password_confirmation' => 'Brandnew1'];

        $this->withToken($current)->postJson('/api/profile/password', ['current_password' => 'wrong'] + $body)->assertStatus(422);

        $this->withToken($current)->postJson('/api/profile/password', $body)->assertOk();

        $this->assertTrue(Hash::check('Brandnew1', $user->fresh()->password_hash));
        $this->assertNull($user->tokens()->find($other->accessToken->id));
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_the_new_password_must_differ_and_be_strong(): void
    {
        Sanctum::actingAs($this->makeUser('parent'));

        $this->postJson('/api/profile/password', [
            'current_password' => 'password', 'password' => 'password', 'password_confirmation' => 'password',
        ])->assertStatus(422);

        $this->postJson('/api/profile/password', [
            'current_password' => 'password', 'password' => 'weak', 'password_confirmation' => 'weak',
        ])->assertStatus(422);
    }

    // ---- teacher accounts created by the owner ----

    private function owner(): User
    {
        return $this->makeNursery()->owner;
    }

    private function newTeacher(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Lina Teacher', 'email' => 'lina@example.test', 'phone' => '0791111111', 'password' => 'Temp12345',
        ];
    }

    public function test_the_owner_creates_a_teacher_who_must_change_the_temporary_password(): void
    {
        $owner = $this->owner();
        Sanctum::actingAs($owner);

        $this->postJson('/api/owner/teachers', $this->newTeacher())->assertCreated();

        $user = User::where('email', 'lina@example.test')->first();
        $this->assertSame('teacher', $user->role);
        $this->assertTrue($user->must_change_password);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame($owner->nursery->id, $user->teacher->nursery_id);
        $this->assertSame('active', $user->teacher->status);
    }

    public function test_a_new_teacher_can_sign_in_then_must_change_the_password(): void
    {
        Sanctum::actingAs($this->owner());
        $this->postJson('/api/owner/teachers', $this->newTeacher())->assertCreated();
        $this->app['auth']->forgetGuards();

        $token = $this->postJson('/api/login', ['email' => 'lina@example.test', 'password' => 'Temp12345'])
            ->assertOk()
            ->json('token');

        $this->withToken($token)->getJson('/api/teacher/class')->assertForbidden();

        $this->withToken($token)->postJson('/api/teacher/password', [
            'current_password' => 'Temp12345', 'password' => 'MyOwn12345', 'password_confirmation' => 'MyOwn12345',
        ])->assertOk();

        $this->assertFalse(User::where('email', 'lina@example.test')->first()->must_change_password);
    }

    public function test_creating_a_teacher_checks_the_fields(): void
    {
        $nursery = $this->makeNursery();
        $taken = $this->makeUser('parent');
        Sanctum::actingAs($nursery->owner);

        $this->postJson('/api/owner/teachers', $this->newTeacher(['email' => $taken->email]))->assertStatus(422);
        $this->postJson('/api/owner/teachers', $this->newTeacher(['password' => 'weak']))->assertStatus(422);
        $this->postJson('/api/owner/teachers', $this->newTeacher(['classroom_id' => 9999]))->assertStatus(422);
        $this->postJson('/api/owner/teachers', $this->newTeacher(['classroom_id' => $this->makeClassroom($this->makeNursery())->id]))->assertStatus(422);

        $this->assertSame(0, Teacher::count());
    }

    public function test_an_owner_without_a_nursery_cannot_add_teachers(): void
    {
        Sanctum::actingAs($this->makeUser('owner'));

        $this->postJson('/api/owner/teachers', $this->newTeacher())->assertStatus(409);
    }

    public function test_one_classroom_has_one_teacher(): void
    {
        $nursery = $this->makeNursery();
        $room = $this->makeClassroom($nursery);
        Sanctum::actingAs($nursery->owner);

        $this->postJson('/api/owner/teachers', $this->newTeacher(['classroom_id' => $room->id]))->assertCreated();
        $this->postJson('/api/owner/teachers', $this->newTeacher(['email' => 'second@example.test', 'classroom_id' => $room->id]))->assertStatus(422);
    }

    public function test_deactivating_a_teacher_closes_her_sessions_and_frees_the_classroom(): void
    {
        $nursery = $this->makeNursery();
        $room = $this->makeClassroom($nursery);
        $user = $this->makeTeacher($nursery, $room);
        $user->createToken('phone');
        Sanctum::actingAs($nursery->owner);

        $this->postJson("/api/owner/teachers/{$user->teacher->id}/deactivate")->assertOk();

        $teacher = $user->teacher->fresh();
        $this->assertSame('inactive', $teacher->status);
        $this->assertNull($teacher->classroom_id);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_an_inactive_teacher_cannot_be_put_in_a_classroom_until_activated(): void
    {
        $nursery = $this->makeNursery();
        $room = $this->makeClassroom($nursery);
        $user = $this->makeTeacher($nursery);
        $user->teacher->update(['status' => 'inactive']);
        Sanctum::actingAs($nursery->owner);

        $this->patchJson("/api/owner/teachers/{$user->teacher->id}/classroom", ['classroom_id' => $room->id])
            ->assertStatus(409)
            ->assertJsonPath('code', 'teacher_inactive');

        $this->postJson("/api/owner/teachers/{$user->teacher->id}/activate")->assertOk();
        $this->patchJson("/api/owner/teachers/{$user->teacher->id}/classroom", ['classroom_id' => $room->id])->assertOk();
    }

    public function test_resetting_a_teacher_password_forces_a_change_and_closes_sessions(): void
    {
        $nursery = $this->makeNursery();
        $user = $this->makeTeacher($nursery);
        $user->createToken('phone');
        Sanctum::actingAs($nursery->owner);

        $this->postJson("/api/owner/teachers/{$user->teacher->id}/reset-password", ['password' => 'weak'])->assertStatus(422);
        $this->postJson("/api/owner/teachers/{$user->teacher->id}/reset-password", ['password' => 'Temp98765'])->assertOk();

        $user->refresh();
        $this->assertTrue($user->must_change_password);
        $this->assertTrue(Hash::check('Temp98765', $user->password_hash));
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_the_owner_edits_name_phone_and_hire_date_but_not_the_email(): void
    {
        $nursery = $this->makeNursery();
        $user = $this->makeTeacher($nursery);
        Sanctum::actingAs($nursery->owner);

        $this->patchJson("/api/owner/teachers/{$user->teacher->id}", [
            'name' => 'Renamed', 'phone' => '0792222222', 'hire_date' => '2026-01-15', 'email' => 'changed@example.test',
        ])->assertOk();

        $user->refresh();
        $this->assertSame('Renamed', $user->name);
        $this->assertNotSame('changed@example.test', $user->email);
        $this->assertSame('2026-01-15', $user->teacher->hire_date->toDateString());

        $this->patchJson("/api/owner/teachers/{$user->teacher->id}", ['name' => 'X', 'hire_date' => '2099-01-01'])->assertStatus(422);
    }
}
