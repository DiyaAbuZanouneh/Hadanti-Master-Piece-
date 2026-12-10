<?php

namespace Tests\Feature\Accounts;

use App\Mail\EmailVerificationOtp;
use App\Mail\PasswordResetOtp;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Support\Scenario;
use Tests\TestCase;

class OtpFlowsTest extends TestCase
{
    use RefreshDatabase, Scenario;

    // ---- email verification ----

    private function storeVerificationCode($user, string $code = '123456'): void
    {
        Cache::put('email-otp:' . $user->id, Hash::make($code), now()->addMinutes(10));
    }

    public function test_the_verification_code_is_sent_only_to_an_unverified_parent_or_owner(): void
    {
        Mail::fake();
        $unverified = $this->makeUser('parent', ['email_verified_at' => null]);
        $verified = $this->makeUser('parent');

        $this->postJson('/api/email/verification/send', ['email' => $unverified->email])->assertOk();
        $this->postJson('/api/email/verification/send', ['email' => $verified->email])->assertOk();
        $this->postJson('/api/email/verification/send', ['email' => 'nobody@example.test'])->assertOk();

        Mail::assertSent(EmailVerificationOtp::class, 1);
        $this->assertTrue(Cache::has('email-otp:' . $unverified->id));
    }

    public function test_the_answer_does_not_reveal_whether_an_email_has_an_account(): void
    {
        Mail::fake();
        $unverified = $this->makeUser('parent', ['email_verified_at' => null]);

        $known = $this->postJson('/api/email/verification/send', ['email' => $unverified->email]);
        $unknown = $this->postJson('/api/email/verification/send', ['email' => 'nobody@example.test']);

        $this->assertSame($known->json(), $unknown->json());
    }

    public function test_the_right_code_verifies_the_email_and_signs_in(): void
    {
        $user = $this->makeUser('parent', ['email_verified_at' => null]);
        $this->storeVerificationCode($user);

        $this->postJson('/api/email/verification/verify', ['email' => $user->email, 'code' => '123456'])
            ->assertOk()
            ->assertJsonStructure(['token', 'user']);

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertFalse(Cache::has('email-otp:' . $user->id));
    }

    public function test_a_wrong_code_is_refused_and_the_email_stays_unverified(): void
    {
        $user = $this->makeUser('parent', ['email_verified_at' => null]);
        $this->storeVerificationCode($user);

        $this->postJson('/api/email/verification/verify', ['email' => $user->email, 'code' => '000000'])->assertStatus(400);

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_after_five_wrong_tries_even_the_right_code_is_refused(): void
    {
        $user = $this->makeUser('parent', ['email_verified_at' => null]);
        $this->storeVerificationCode($user);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/email/verification/verify', ['email' => $user->email, 'code' => '000000'])->assertStatus(400);
        }

        $this->postJson('/api/email/verification/verify', ['email' => $user->email, 'code' => '123456'])->assertStatus(400);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_an_expired_verification_code_is_refused(): void
    {
        $user = $this->makeUser('parent', ['email_verified_at' => null]);
        $this->storeVerificationCode($user);

        Carbon::setTestNow(now()->addMinutes(11));

        $this->postJson('/api/email/verification/verify', ['email' => $user->email, 'code' => '123456'])->assertStatus(400);
    }

    // ---- password reset ----

    private function storeResetCode($user, string $code = '654321', ?Carbon $at = null): void
    {
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => Hash::make($code), 'created_at' => $at ?? now()]
        );
    }

    private function reset($user, string $code, string $password = 'NewSecret1')
    {
        return $this->postJson('/api/password/reset', [
            'email' => $user->email, 'code' => $code, 'password' => $password, 'password_confirmation' => $password,
        ]);
    }

    public function test_the_reset_code_goes_to_an_active_account_and_the_answer_is_the_same_for_others(): void
    {
        Mail::fake();
        $user = $this->makeUser('parent');
        $inactive = $this->makeUser('parent', ['status' => 'inactive']);

        $known = $this->postJson('/api/password/otp', ['email' => $user->email]);
        $unknown = $this->postJson('/api/password/otp', ['email' => 'nobody@example.test']);
        $this->postJson('/api/password/otp', ['email' => $inactive->email]);

        $this->assertSame($known->json(), $unknown->json());
        Mail::assertSent(PasswordResetOtp::class, 1);
        $this->assertTrue(DB::table('password_reset_tokens')->where('email', $user->email)->exists());
    }

    public function test_the_right_code_changes_the_password_and_closes_every_session(): void
    {
        $user = $this->makeUser('parent', ['must_change_password' => true]);
        $user->createToken('old');
        $this->storeResetCode($user);

        $this->reset($user, '654321')->assertOk();

        $user->refresh();
        $this->assertTrue(Hash::check('NewSecret1', $user->password_hash));
        $this->assertFalse($user->must_change_password);
        $this->assertSame(0, $user->tokens()->count());
        $this->assertFalse(DB::table('password_reset_tokens')->where('email', $user->email)->exists());
    }

    public function test_the_new_password_works_for_signing_in(): void
    {
        $user = $this->makeUser('parent');
        $this->storeResetCode($user);
        $this->reset($user, '654321')->assertOk();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'NewSecret1'])->assertOk();
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertUnauthorized();
    }

    public function test_a_wrong_or_used_code_is_refused(): void
    {
        $user = $this->makeUser('parent');
        $this->storeResetCode($user);

        $this->reset($user, '111111')->assertStatus(400);
        $this->reset($user, '654321')->assertOk();
        $this->reset($user, '654321', 'Another123')->assertStatus(400);
    }

    public function test_an_expired_reset_code_is_refused(): void
    {
        $user = $this->makeUser('parent');
        $this->storeResetCode($user, '654321', now()->subMinutes(11));

        $this->reset($user, '654321')->assertStatus(400);
    }

    public function test_five_wrong_tries_lock_the_code(): void
    {
        $user = $this->makeUser('parent');
        $this->storeResetCode($user);

        for ($i = 0; $i < 5; $i++) {
            $this->reset($user, '000000')->assertStatus(400);
        }

        $this->reset($user, '654321')->assertStatus(400);
        $this->assertFalse(Hash::check('NewSecret1', $user->fresh()->password_hash));
    }

    public function test_a_weak_new_password_is_refused_before_the_code_is_used(): void
    {
        $user = $this->makeUser('parent');
        $this->storeResetCode($user);

        $this->reset($user, '654321', 'weak')->assertStatus(422);
        $this->reset($user, '654321')->assertOk();
    }

    public function test_an_unknown_email_gets_the_same_refusal_as_a_wrong_code(): void
    {
        $user = $this->makeUser('parent');
        $this->storeResetCode($user);

        $wrongCode = $this->reset($user, '111111');
        $ghost = $this->postJson('/api/password/reset', [
            'email' => 'nobody@example.test', 'code' => '111111', 'password' => 'NewSecret1', 'password_confirmation' => 'NewSecret1',
        ]);

        $this->assertSame($wrongCode->status(), $ghost->status());
        $this->assertSame($wrongCode->json(), $ghost->json());
    }
}
