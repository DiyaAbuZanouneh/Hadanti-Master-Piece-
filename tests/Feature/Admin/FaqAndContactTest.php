<?php

namespace Tests\Feature\Admin;

use App\Models\AdminLog;
use App\Models\ContactMessage;
use App\Models\Faq;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\Scenario;
use Tests\TestCase;

class FaqAndContactTest extends TestCase
{
    use RefreshDatabase, Scenario;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeUser('admin');
        Sanctum::actingAs($this->admin);
    }

    private function faqPayload(array $overrides = []): array
    {
        return $overrides + [
            'category' => 'parents',
            'question_ar' => 'سؤال','question_en' => 'Question',
            'answer_ar' => 'جواب', 'answer_en' => 'Answer',
            'sort_order' => 1, 'is_active' => true,
        ];
    }

    // ---- FAQ ----

    public function test_the_admin_adds_edits_and_deletes_a_question(): void
    {
        $id = $this->postJson('/api/admin/faqs', $this->faqPayload())->assertCreated()->json('faq.id');

        $this->putJson("/api/admin/faqs/{$id}", $this->faqPayload(['question_en' => 'Changed', 'is_active' => false]))
            ->assertOk();

        $faq = Faq::find($id);
        $this->assertSame('Changed', $faq->question_en);
        $this->assertFalse($faq->is_active);

        $this->getJson('/api/admin/faqs')->assertOk()->assertJsonCount(1);

        $this->deleteJson("/api/admin/faqs/{$id}")->assertOk();
        $this->assertSame(0, Faq::count());
    }

    public function test_a_question_needs_both_languages(): void
    {
        foreach (['question_ar', 'question_en', 'answer_ar', 'answer_en'] as $field) {
            $this->postJson('/api/admin/faqs', $this->faqPayload([$field => '']))->assertUnprocessable();
        }

        $this->postJson('/api/admin/faqs', $this->faqPayload(['sort_order' => -1]))->assertUnprocessable();
        $this->assertSame(0, Faq::count());
    }

    public function test_faq_changes_are_written_to_the_admin_log(): void
    {
        $this->postJson('/api/admin/faqs', $this->faqPayload())->assertCreated();

        $this->assertTrue(AdminLog::where('action', 'faq.store')->where('user_id', $this->admin->id)->exists());
    }

    public function test_other_roles_cannot_manage_questions(): void
    {
        Sanctum::actingAs($this->makeUser('parent'));

        $this->getJson('/api/admin/faqs')->assertForbidden();
        $this->postJson('/api/admin/faqs', $this->faqPayload())->assertForbidden();
    }

    // ---- contact messages ----

    private function message(array $overrides = []): ContactMessage
    {
        return ContactMessage::create($overrides + [
            'name' => 'Sara', 'email' => 'sara@example.test', 'message' => 'A long enough message', 'status' => 'new',
        ]);
    }

    public function test_the_admin_lists_messages_and_filters_by_status(): void
    {
        $this->message();
        $this->message(['status' => 'handled']);

        $this->getJson('/api/admin/contact-messages')->assertOk()->assertJsonPath('total', 2);
        $this->getJson('/api/admin/contact-messages?status=new')->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/api/admin/contact-messages?status=bogus')->assertUnprocessable();
    }

    public function test_the_admin_marks_a_message_handled_and_can_reopen_it(): void
    {
        $message = $this->message();

        $this->patchJson("/api/admin/contact-messages/{$message->id}", ['status' => 'handled', 'admin_note' => 'Called her'])
            ->assertOk();

        $message->refresh();
        $this->assertSame('handled', $message->status);
        $this->assertSame($this->admin->id, $message->handled_by);
        $this->assertNotNull($message->handled_at);
        $this->assertSame('Called her', $message->admin_note);

        $this->patchJson("/api/admin/contact-messages/{$message->id}", ['status' => 'new'])->assertOk();

        $message->refresh();
        $this->assertSame('new', $message->status);
        $this->assertNull($message->handled_by);
        $this->assertNull($message->handled_at);
    }

    public function test_other_roles_cannot_read_the_contact_messages(): void
    {
        $message = $this->message();
        Sanctum::actingAs($this->makeUser('owner'));

        $this->getJson('/api/admin/contact-messages')->assertForbidden();
        $this->patchJson("/api/admin/contact-messages/{$message->id}", ['status' => 'handled'])->assertForbidden();
    }
}
