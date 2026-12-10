<?php

namespace Tests\Feature\Accounts;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\Scenario;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase, Scenario;

    private function registration(array $overrides = []): array
    {
        return $overrides + [
            'name'                  => 'Sara Ahmad',
            'email'                 => 'sara@example.test',
            'phone'                 => '0791234567',
            'password'              => 'Secret123',
            'password_confirmation' => 'Secret123',
            'role'                  => 'parent',
        ];
    }

    public function test_registering_creates_an_unverified_account_without_a_token(): void
    {
        $this->postJson('/api/register', $this->registration())
            ->assertCreated()
            ->assertJsonMissingPath('token');

        $user = User::where('email', 'sara@example.test')->first();
        $this->assertSame('parent', $user->role);
        $this->assertSame('active', $user->status);
        $this->assertNull($user->email_verified_at);
        $this->assertNotSame('Secret123', $user->password_hash);
    }

    public function test_only_parent_and_owner_can_register_themselves(): void
    {
        $this->postJson('/api/register', $this->registration(['role' => 'admin']))->assertStatus(422);
        $this->postJson('/api/register', $this->registration(['role' => 'teacher']))->assertStatus(422);

        $this->assertSame(0, User::count());
    }

    public function test_registration_checks_the_fields(): void
    {
        $this->makeUser('parent', ['email' => 'taken@example.test']);

        $this->postJson('/api/register', $this->registration(['email' => 'taken@example.test']))->assertStatus(422);
        $this->postJson('/api/register', $this->registration(['password' => 'short1', 'password_confirmation' => 'short1']))->assertStatus(422);
        $this->postJson('/api/register', $this->registration(['password' => 'onlyletters', 'password_confirmation' => 'onlyletters']))->assertStatus(422);
        $this->postJson('/api/register', $this->registration(['password_confirmation' => 'Different1']))->assertStatus(422);
        $this->postJson('/api/register', $this->registration(['phone' => 'abc']))->assertStatus(422);
        $this->postJson('/api/register', $this->registration(['email' => 'not-an-email']))->assertStatus(422);
    }

    public function test_a_verified_user_signs_in_and_gets_a_token(): void
    {
        $user = $this->makeUser('parent');

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['token', 'user'])
            ->assertJsonMissingPath('user.password_hash');

        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_remember_me_gives_a_longer_token(): void
    {
        $user = $this->makeUser('parent');

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertOk();
        $short = $user->tokens()->latest('id')->first()->expires_at;

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password', 'remember' => true])->assertOk();
        $long = $user->tokens()->latest('id')->first()->expires_at;

        $this->assertTrue($long->greaterThan($short->copy()->addDays(20)));
    }

    public function test_a_wrong_password_or_unknown_email_gets_the_same_answer(): void
    {
        $user = $this->makeUser('parent');

        $wrong = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'nope'])->assertUnauthorized();
        $unknown = $this->postJson('/api/login', ['email' => 'nobody@example.test', 'password' => 'nope'])->assertUnauthorized();

        $this->assertSame($wrong->json('message'), $unknown->json('message'));
    }

    public function test_an_unverified_account_must_verify_first(): void
    {
        $user = $this->makeUser('parent', ['email_verified_at' => null]);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('code', 'email_unverified');
    }

    public function test_an_inactive_account_cannot_sign_in(): void
    {
        $user = $this->makeUser('parent', ['status' => 'suspended']);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertForbidden();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_a_deactivated_teacher_cannot_sign_in(): void
    {
        $teacher = $this->makeTeacher($this->makeNursery());
        $teacher->teacher->update(['status' => 'inactive']);

        $this->postJson('/api/login', ['email' => $teacher->email, 'password' => 'password'])->assertForbidden();
    }

    public function test_me_returns_the_signed_in_user_without_the_password(): void
    {
        $user = $this->makeUser('owner');
        Sanctum::actingAs($user);

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('email', $user->email)
            ->assertJsonMissingPath('password_hash');
    }

    public function test_logging_out_deletes_only_that_token(): void
    {
        $user = $this->makeUser('parent');
        $first = $user->createToken('a')->plainTextToken;
        $user->createToken('b');

        $this->withToken($first)->postJson('/api/logout')->assertOk();

        $this->assertSame(1, $user->tokens()->count());
    }
}
