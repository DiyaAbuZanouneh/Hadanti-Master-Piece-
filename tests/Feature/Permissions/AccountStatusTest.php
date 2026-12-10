<?php

namespace Tests\Feature\Permissions;

use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;
use Tests\Support\Scenario;
use Tests\TestCase;

class AccountStatusTest extends TestCase
{
    use RefreshDatabase, Scenario;

    public function test_an_inactive_parent_is_turned_away_and_the_tokens_are_deleted(): void
    {
        $parent = $this->makeUser('parent', ['status' => 'inactive']);
        $token = $parent->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/parent/bookings')->assertUnauthorized();

        $this->assertSame(0, $parent->tokens()->count());
    }

    public function test_a_suspended_owner_is_turned_away(): void
    {
        $owner = $this->makeUser('owner', ['status' => 'suspended']);
        Sanctum::actingAs($owner);

        $this->getJson('/api/owner/bookings')->assertUnauthorized();
    }

    public function test_an_account_deactivated_while_signed_in_loses_access_at_once(): void
    {
        $parent = $this->makeUser('parent');
        $token = $parent->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/parent/bookings')->assertOk();

        $parent->update(['status' => 'inactive']);

        // Each real request starts fresh: forget the user the guard kept from the first call
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/parent/bookings')->assertUnauthorized();
    }

    public function test_a_deactivated_teacher_loses_access_even_with_an_active_account(): void
    {
        $nursery = $this->makeNursery();
        $teacher = $this->makeTeacher($nursery);
        Teacher::where('user_id', $teacher->id)->update(['status' => 'inactive']);
        Sanctum::actingAs($teacher->fresh());

        $this->getJson('/api/teacher/class')->assertUnauthorized();
    }

    public function test_a_teacher_on_a_temporary_password_must_change_it_first(): void
    {
        $nursery = $this->makeNursery();
        $teacher = $this->makeTeacher($nursery, $this->makeClassroom($nursery), ['must_change_password' => true]);
        Sanctum::actingAs($teacher);

        $this->getJson('/api/teacher/class')
            ->assertForbidden()
            ->assertJsonPath('code', 'password_change_required');
        $this->getJson('/api/teacher/profile')->assertForbidden();
        $this->getJson('/api/profile')->assertForbidden();

        // The ways out stay open: who am I, and the password change itself
        $this->getJson('/api/me')->assertOk();
        $this->postJson('/api/teacher/password', [])->assertStatus(422);
    }

    public function test_after_changing_the_password_the_teacher_gets_in(): void
    {
        $nursery = $this->makeNursery();
        $teacher = $this->makeTeacher($nursery, $this->makeClassroom($nursery), ['must_change_password' => true]);
        $teacher->update(['must_change_password' => false]);
        Sanctum::actingAs($teacher->fresh());

        $this->getJson('/api/teacher/class')->assertOk();
    }

    public function test_requests_are_limited_per_route(): void
    {
        $booking = $this->makeBooking('pending');
        Sanctum::actingAs($booking->nursery->owner);

        for ($i = 0; $i < 10; $i++) {
            $this->assertNotSame(429, $this->postJson("/api/owner/bookings/{$booking->id}/cancel", ['reason' => 'x'])->status());
        }

        $this->postJson("/api/owner/bookings/{$booking->id}/cancel", ['reason' => 'x'])->assertStatus(429);
    }

    public function test_the_sixth_wrong_password_in_a_minute_is_blocked(): void
    {
        RateLimiter::clear('login');
        $user = $this->makeUser('parent');

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])->assertUnauthorized();
        }

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])->assertStatus(429);
    }
}
