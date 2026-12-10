<?php

namespace Tests\Feature\Admin;

use App\Mail\NurseryStatusChanged;
use App\Models\AdminLog;
use App\Models\LicenseRenewal;
use App\Models\Notification;
use App\Models\NurseryImage;
use App\Services\CloudImages;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\Support\FakeCloudImages;
use Tests\Support\Scenario;
use Tests\TestCase;

class NurseryReviewTest extends TestCase
{
    use RefreshDatabase, Scenario;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-10 10:00:00');
        Mail::fake();
        Sanctum::actingAs($this->makeUser('admin'));
    }

    private function nursery(string $status = 'pending', array $overrides = [])
    {
        return $this->makeNursery(null, ['status' => $status] + $overrides);
    }

    public function test_approving_a_pending_nursery_tells_the_owner_by_mail(): void
    {
        $nursery = $this->nursery();

        $this->postJson("/api/admin/nurseries/{$nursery->id}/approve")->assertOk();

        $nursery->refresh();
        $this->assertSame('approved', $nursery->status);
        $this->assertNotNull($nursery->reviewed_at);
        $this->assertNotNull($nursery->reviewed_by);
        Mail::assertQueued(NurseryStatusChanged::class);
    }

    public function test_only_a_pending_nursery_can_be_approved_or_rejected(): void
    {
        foreach (['approved', 'rejected', 'suspended'] as $status) {
            $nursery = $this->nursery($status);

            $this->postJson("/api/admin/nurseries/{$nursery->id}/approve")->assertStatus(409);
            $this->postJson("/api/admin/nurseries/{$nursery->id}/reject", ['reason' => 'x'])->assertStatus(409);

            $this->assertSame($status, $nursery->fresh()->status);
        }
    }

    public function test_a_nursery_with_an_expired_license_cannot_be_approved(): void
    {
        $nursery = $this->nursery('pending', ['license_expiry' => '2026-12-01']);

        $this->postJson("/api/admin/nurseries/{$nursery->id}/approve")
            ->assertStatus(409)->assertJsonPath('code', 'license_expired');

        $this->assertSame('pending', $nursery->fresh()->status);
    }

    public function test_rejecting_needs_a_reason_and_keeps_it_for_the_owner(): void
    {
        $nursery = $this->nursery();

        $this->postJson("/api/admin/nurseries/{$nursery->id}/reject", [])->assertStatus(422);
        $this->postJson("/api/admin/nurseries/{$nursery->id}/reject", ['reason' => 'Blurry license'])->assertOk();

        $nursery->refresh();
        $this->assertSame('rejected', $nursery->status);
        $this->assertSame('Blurry license', $nursery->reject_reason);
    }

    public function test_suspending_and_activating_follow_the_status_rules(): void
    {
        $pending = $this->nursery('pending');
        $approved = $this->nursery('approved');

        $this->postJson("/api/admin/nurseries/{$pending->id}/suspend")->assertStatus(409);
        $this->postJson("/api/admin/nurseries/{$approved->id}/activate")->assertStatus(409);

        $this->postJson("/api/admin/nurseries/{$approved->id}/suspend")->assertOk();
        $this->assertSame('suspended', $approved->fresh()->status);

        $this->postJson("/api/admin/nurseries/{$approved->id}/activate")->assertOk();
        $this->assertSame('approved', $approved->fresh()->status);
    }

    public function test_a_suspended_nursery_with_an_expired_license_cannot_be_activated(): void
    {
        $nursery = $this->nursery('suspended', ['license_expiry' => '2026-12-01']);

        $this->postJson("/api/admin/nurseries/{$nursery->id}/activate")
            ->assertStatus(409)->assertJsonPath('code', 'license_expired');
    }

    public function test_a_suspended_nursery_cannot_be_booked(): void
    {
        $nursery = $this->nursery('approved');
        $this->postJson("/api/admin/nurseries/{$nursery->id}/suspend")->assertOk();

        $this->assertFalse(\App\Models\Nursery::bookable()->whereKey($nursery->id)->exists());
    }

    public function test_the_license_is_updated_with_a_unique_number_and_a_future_date(): void
    {
        $nursery = $this->nursery('approved');
        $other = $this->nursery('approved', ['license_number' => 'LIC-2']);

        $this->patchJson("/api/admin/nurseries/{$nursery->id}/license", ['license_number' => 'LIC-2', 'license_expiry' => '2027-12-01'])->assertStatus(422);
        $this->patchJson("/api/admin/nurseries/{$nursery->id}/license", ['license_number' => 'LIC-9', 'license_expiry' => '2026-01-01'])->assertStatus(422);
        $this->patchJson("/api/admin/nurseries/{$nursery->id}/license", ['license_number' => 'LIC-9', 'license_expiry' => '2027-12-01'])->assertOk();

        $this->assertSame('LIC-9', $nursery->fresh()->license_number);
    }

    public function test_a_pending_nursery_license_cannot_be_edited_by_this_route(): void
    {
        $nursery = $this->nursery('pending');

        $this->patchJson("/api/admin/nurseries/{$nursery->id}/license", ['license_number' => 'LIC-9', 'license_expiry' => '2027-12-01'])->assertStatus(409);
    }

    public function test_the_admin_fixes_details_and_the_owner_is_told_but_the_status_stays(): void
    {
        $nursery = $this->nursery('approved');

        $this->putJson("/api/admin/nurseries/{$nursery->id}/info", [
            'name' => 'Fixed Name', 'region' => 'Irbid', 'address' => 'Main st', 'phone' => '0791234567',
        ])->assertOk();

        $nursery->refresh();
        $this->assertSame('Fixed Name', $nursery->name);
        $this->assertSame('approved', $nursery->status);
        $this->assertTrue(Notification::where('user_id', $nursery->owner_id)->where('type', 'nursery_edited')->exists());

        $this->putJson("/api/admin/nurseries/{$nursery->id}/info", ['name' => '', 'region' => 'x'])->assertStatus(422);
        $this->putJson("/api/admin/nurseries/{$nursery->id}/info", ['name' => 'N', 'region' => 'x', 'phone' => 'abc'])->assertStatus(422);
    }

    public function test_the_admin_removes_inappropriate_content_without_writing_any(): void
    {
        $fake = new FakeCloudImages();
        $this->instance(CloudImages::class, $fake);
        $nursery = $this->nursery('approved', ['description' => 'Rude text', 'logo' => 'https://res.cloudinary.test/image/upload/v1/l.jpg']);
        $image = NurseryImage::create(['nursery_id' => $nursery->id, 'path' => 'https://res.cloudinary.test/image/upload/v1/g.jpg']);

        $this->deleteJson("/api/admin/nurseries/{$nursery->id}/description")->assertOk();
        $this->deleteJson("/api/admin/nurseries/{$nursery->id}/logo")->assertOk();
        $this->deleteJson("/api/admin/nurseries/{$nursery->id}/images/{$image->id}")->assertOk();

        $nursery->refresh();
        $this->assertNull($nursery->description);
        $this->assertNull($nursery->logo);
        $this->assertNull(NurseryImage::find($image->id));
        $this->assertCount(2, $fake->deleted);
        $this->assertSame(3, Notification::where('user_id', $nursery->owner_id)->where('type', 'nursery_edited')->count());
    }

    public function test_an_image_of_another_nursery_is_not_removed_through_this_one(): void
    {
        $mine = $this->nursery('approved');
        $theirs = $this->nursery('approved');
        $image = NurseryImage::create(['nursery_id' => $theirs->id, 'path' => 'x']);

        $this->deleteJson("/api/admin/nurseries/{$mine->id}/images/{$image->id}")->assertNotFound();

        $this->assertNotNull(NurseryImage::find($image->id));
    }

    // ---- license renewals ----

    private function renewal($nursery, array $overrides = []): LicenseRenewal
    {
        return LicenseRenewal::create($overrides + [
            'nursery_id' => $nursery->id, 'license_number' => 'NEW-1', 'license_expiry' => '2027-12-01',
            'license_file' => 'licenses/new.pdf', 'status' => 'pending',
        ]);
    }

    public function test_approving_a_renewal_updates_the_license_and_tells_the_owner(): void
    {
        $nursery = $this->nursery('approved', ['license_number' => 'OLD-1', 'license_expiry' => '2026-12-20']);
        $renewal = $this->renewal($nursery);

        $this->postJson("/api/admin/license-renewals/{$renewal->id}/approve")->assertOk()->assertJsonPath('reactivated', false);

        $nursery->refresh();
        $this->assertSame('NEW-1', $nursery->license_number);
        $this->assertSame('2027-12-01', $nursery->license_expiry->toDateString());
        $this->assertSame('approved', $renewal->fresh()->status);
        $this->assertTrue(Notification::where('user_id', $nursery->owner_id)->where('type', 'license_renewal_approved')->exists());
    }

    public function test_approving_a_renewal_reactivates_a_nursery_suspended_for_an_expired_license(): void
    {
        $nursery = $this->nursery('suspended', ['license_expiry' => '2026-12-01']);
        $renewal = $this->renewal($nursery);

        $this->postJson("/api/admin/license-renewals/{$renewal->id}/approve")->assertOk()->assertJsonPath('reactivated', true);

        $this->assertSame('approved', $nursery->fresh()->status);
    }

    public function test_a_suspension_with_a_valid_license_is_kept_after_a_renewal(): void
    {
        $nursery = $this->nursery('suspended', ['license_expiry' => '2027-06-01']);
        $renewal = $this->renewal($nursery);

        $this->postJson("/api/admin/license-renewals/{$renewal->id}/approve")->assertOk()->assertJsonPath('reactivated', false);

        $this->assertSame('suspended', $nursery->fresh()->status);
    }

    public function test_a_renewal_is_reviewed_once_and_only_with_a_future_date_and_a_free_number(): void
    {
        $nursery = $this->nursery('approved');
        $this->nursery('approved', ['license_number' => 'TAKEN']);

        $past = $this->renewal($nursery, ['license_expiry' => '2026-12-09']);
        $this->postJson("/api/admin/license-renewals/{$past->id}/approve")->assertStatus(409)->assertJsonPath('code', 'license_expired');

        $taken = $this->renewal($nursery, ['license_number' => 'TAKEN']);
        $this->postJson("/api/admin/license-renewals/{$taken->id}/approve")->assertStatus(409)->assertJsonPath('code', 'license_taken');

        $good = $this->renewal($nursery);
        $this->postJson("/api/admin/license-renewals/{$good->id}/approve")->assertOk();
        $this->postJson("/api/admin/license-renewals/{$good->id}/approve")->assertStatus(409)->assertJsonPath('code', 'already_reviewed');
    }

    public function test_rejecting_a_renewal_needs_a_reason_and_leaves_the_license_alone(): void
    {
        $nursery = $this->nursery('approved', ['license_number' => 'OLD-1']);
        $renewal = $this->renewal($nursery);

        $this->postJson("/api/admin/license-renewals/{$renewal->id}/reject", [])->assertStatus(422);
        $this->postJson("/api/admin/license-renewals/{$renewal->id}/reject", ['reason' => 'Unreadable'])->assertOk();
        $this->postJson("/api/admin/license-renewals/{$renewal->id}/reject", ['reason' => 'Again'])->assertStatus(409);

        $this->assertSame('OLD-1', $nursery->fresh()->license_number);
        $this->assertSame('Unreadable', $renewal->fresh()->reject_reason);
        $this->assertTrue(Notification::where('user_id', $nursery->owner_id)->where('type', 'license_renewal_rejected')->exists());
    }

    // ---- the action log ----

    public function test_a_successful_change_is_logged_without_passwords_and_a_failed_one_is_not(): void
    {
        $nursery = $this->nursery();

        $this->postJson("/api/admin/nurseries/{$nursery->id}/reject", [])->assertStatus(422);
        $this->assertSame(0, AdminLog::count());

        $this->postJson("/api/admin/nurseries/{$nursery->id}/reject", ['reason' => 'No', 'password' => 'secret'])->assertOk();

        $log = AdminLog::first();
        $this->assertSame('nursery.reject', $log->action);
        $this->assertSame('nursery', $log->subject_type);
        $this->assertSame($nursery->id, $log->subject_id);
        $this->assertSame('No', $log->details['reason']);
        $this->assertArrayNotHasKey('password', $log->details);
    }

    public function test_reading_is_not_logged(): void
    {
        $this->nursery();

        $this->getJson('/api/admin/nurseries')->assertOk();

        $this->assertSame(0, AdminLog::count());
    }
}
