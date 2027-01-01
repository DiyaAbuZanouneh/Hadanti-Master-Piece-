<?php

namespace Tests\Feature\Site;

use App\Models\CancellationPolicy;
use App\Models\CommissionSetting;
use App\Models\ContactMessage;
use App\Models\Faq;
use App\Models\Notification;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Scenario;
use Tests\TestCase;

// The pages and the API a visitor can use without an account
class PublicSiteTest extends TestCase
{
    use RefreshDatabase, Scenario;

    public function test_the_public_pages_open_without_signing_in(): void
    {
        foreach (['/nurseries', '/pricing', '/for-nurseries', '/contact', '/faq'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    // ---- nurseries ----

    public function test_a_visitor_sees_only_nurseries_that_are_open_for_booking(): void
    {
        $open = $this->makeNursery(null, ['name' => 'Open Nursery']);
        $this->makeNursery(null, ['name' => 'Pending Nursery', 'status' => 'pending']);
        $this->makeNursery(null, ['name' => 'Expired Nursery', 'license_expiry' => now()->subDay()->toDateString()]);
        $this->makeNursery($this->makeUser('owner', ['status' => 'suspended']), ['name' => 'Blocked Owner Nursery']);

        $response = $this->getJson('/api/site/nurseries')->assertOk();

        $this->assertSame(['Open Nursery'], collect($response->json('nurseries.data'))->pluck('name')->all());
        $this->assertSame($open->id, $response->json('nurseries.data.0.id'));
    }

    public function test_private_nursery_data_is_never_sent_to_a_visitor(): void
    {
        $this->makeNursery(null, ['phone' => '0790000000', 'address' => 'Secret street', 'license_number' => 'LIC-1', 'cr_number' => 'CR-1']);

        $nursery = $this->getJson('/api/site/nurseries')->assertOk()->json('nurseries.data.0');

        foreach (['phone', 'address', 'license_number', 'license_file', 'cr_number', 'cr_file', 'owner_id'] as $field) {
            $this->assertArrayNotHasKey($field, $nursery);
        }
    }

    public function test_nurseries_can_be_searched_filtered_by_region_and_sorted_by_price(): void
    {
        config(['ghiras.cities' => []]);

        $this->makeNursery(null, ['name' => 'Alpha', 'region' => 'Amman', 'monthly_price' => 200]);
        $this->makeNursery(null, ['name' => 'Beta', 'region' => 'Irbid', 'monthly_price' => 100]);
        $this->makeNursery(null, ['name' => 'Gamma', 'region' => 'Amman', 'monthly_price' => 150]);

        $names = fn (string $query) => collect($this->getJson('/api/site/nurseries' . $query)->assertOk()->json('nurseries.data'))
            ->pluck('name')->all();

        $this->assertSame(['Beta'], $names('?q=bet'));
        $this->assertSame(['Alpha', 'Gamma'], $names('?region=Amman'));
        $this->assertSame(['Beta', 'Gamma', 'Alpha'], $names('?sort=price'));

        $this->getJson('/api/site/nurseries')->assertJsonPath('regions', ['Amman', 'Irbid']);
        $this->getJson('/api/site/nurseries?sort=nonsense')->assertUnprocessable();
    }

    public function test_nurseries_can_be_filtered_by_a_monthly_price_range(): void
    {
        $this->makeNursery(null, ['name' => 'Alpha', 'monthly_price' => 200]);
        $this->makeNursery(null, ['name' => 'Beta', 'monthly_price' => 100]);
        $this->makeNursery(null, ['name' => 'Gamma', 'monthly_price' => 150]);

        $names = fn (string $query) => collect($this->getJson('/api/site/nurseries' . $query)->assertOk()->json('nurseries.data'))
            ->pluck('name')->all();

        $this->assertSame(['Alpha', 'Gamma'], $names('?min_price=150'));
        $this->assertSame(['Beta', 'Gamma'], $names('?max_price=150'));
        $this->assertSame(['Gamma'], $names('?min_price=120&max_price=180'));
        $this->assertSame([], $names('?max_price=0'));
        $this->getJson('/api/site/nurseries?min_price=-1')->assertUnprocessable();
    }

    public function test_hidden_reviews_do_not_count_in_the_public_rating(): void
    {
        $nursery = $this->makeNursery();
        $booking = $this->makeBooking('completed', ['nursery_id' => $nursery->id, 'nursery' => $nursery]);
        Review::create([
            'booking_id' => $booking->id, 'nursery_id' => $nursery->id, 'parent_id' => $booking->parent_id,
            'stars' => 5, 'comment' => 'Great', 'is_hidden' => false,
        ]);

        $row = $this->getJson('/api/site/nurseries')->assertOk()->json('nurseries.data.0');

        $this->assertSame(1, $row['reviews_count']);
        $this->assertEquals(5, $row['reviews_avg_stars']);
    }

    // ---- parent reviews on the home page ----

    public function test_the_home_page_reviews_show_only_visible_commented_reviews_with_a_first_name(): void
    {
        $nursery = $this->makeNursery(null, ['name' => 'Open Nursery']);
        $parent = $this->makeUser('parent', ['name' => 'Sara Ahmad Hassan', 'email' => 'sara.secret@example.test']);

        foreach ([['Lovely place', false], ['Hidden one', true], [null, false]] as [$comment, $hidden]) {
            $booking = $this->makeBooking('completed', ['nursery_id' => $nursery->id, 'parent' => $parent, 'nursery' => $nursery]);
            Review::create([
                'booking_id' => $booking->id, 'nursery_id' => $nursery->id, 'parent_id' => $parent->id,
                'stars' => 5, 'comment' => $comment, 'is_hidden' => $hidden,
            ]);
        }

        $response = $this->getJson('/api/site/reviews')->assertOk();

        $this->assertCount(1, $response->json('reviews'));
        $this->assertSame('Sara', $response->json('reviews.0.parent'));
        $this->assertSame('Lovely place', $response->json('reviews.0.comment'));
        $this->assertStringNotContainsString('secret', $response->getContent());
        $this->assertStringNotContainsString('Hassan', $response->getContent());
    }

    public function test_the_home_page_shows_only_reviews_of_three_stars_or_more(): void
    {
        $nursery = $this->makeNursery();

        foreach ([[2, 'Not great'], [3, 'Fine'], [5, 'Great']] as [$stars, $comment]) {
            $booking = $this->makeBooking('completed', ['nursery_id' => $nursery->id, 'nursery' => $nursery]);
            Review::create([
                'booking_id' => $booking->id, 'nursery_id' => $nursery->id, 'parent_id' => $booking->parent_id,
                'stars' => $stars, 'comment' => $comment,
            ]);
        }

        $comments = collect($this->getJson('/api/site/reviews')->assertOk()->json('reviews'))->pluck('comment')->sort()->values()->all();

        $this->assertSame(['Fine', 'Great'], $comments);
    }

    public function test_reviews_of_nurseries_that_are_not_open_are_not_shown(): void
    {
        $nursery = $this->makeNursery(null, ['status' => 'pending']);
        $booking = $this->makeBooking('completed', ['nursery_id' => $nursery->id, 'nursery' => $nursery]);
        Review::create([
            'booking_id' => $booking->id, 'nursery_id' => $nursery->id, 'parent_id' => $booking->parent_id,
            'stars' => 4, 'comment' => 'Not public',
        ]);

        $this->assertSame([], $this->getJson('/api/site/reviews')->assertOk()->json('reviews'));
    }

    // ---- pricing and stats ----

    public function test_pricing_is_worked_out_from_the_open_nurseries_and_the_policy(): void
    {
        $this->makeNursery(null, ['daily_price' => 10, 'monthly_price' => 100]);
        $this->makeNursery(null, ['daily_price' => 20, 'monthly_price' => 300]);
        $this->makeNursery(null, ['daily_price' => 1, 'monthly_price' => 1, 'status' => 'pending']);
        CancellationPolicy::current()->update(['full_refund_days' => 5, 'partial_refund_percent' => 40]);

        $this->getJson('/api/site/pricing')
            ->assertOk()
            ->assertJsonPath('nurseries_count', 2)
            ->assertJsonPath('daily.min', 10)
            ->assertJsonPath('daily.max', 20)
            ->assertJsonPath('monthly.avg', 200)
            ->assertJsonPath('policy.full_refund_days', 5)
            ->assertJsonPath('policy.partial_refund_percent', 40)
            ->assertJsonCount(2, 'cheapest')
            ->assertJsonCount(3, 'payment_methods')
            ->assertJsonPath('payment_methods.0.is_available', true)
            ->assertJsonPath('payment_methods.2.is_available', false);
    }

    public function test_pricing_works_when_there_are_no_nurseries_yet(): void
    {
        $this->getJson('/api/site/pricing')
            ->assertOk()
            ->assertJsonPath('nurseries_count', 0)
            ->assertJsonPath('daily.min', null);
    }

    public function test_stats_count_the_open_nurseries_active_parents_and_show_the_commission(): void
    {
        $this->makeNursery();
        $this->makeNursery(null, ['status' => 'pending']);
        $this->makeUser('parent');
        $this->makeUser('parent', ['status' => 'suspended']);
        CommissionSetting::current()->update(['default_rate' => 12.5]);

        $this->getJson('/api/site/stats')
            ->assertOk()
            ->assertJsonPath('nurseries', 1)
            ->assertJsonPath('parents', 1)
            ->assertJsonPath('commission_rate', 12.5);
    }

    public function test_stats_count_covered_regions_once_and_average_only_visible_reviews(): void
    {
        $nursery = $this->makeNursery(null, ['region' => 'Amman']);
        $this->makeNursery(null, ['region' => 'Amman']);
        $this->makeNursery(null, ['region' => 'Irbid']);
        $this->makeNursery(null, ['region' => 'Zarqa', 'status' => 'pending']);

        foreach ([[5, false], [4, false], [1, true]] as [$stars, $hidden]) {
            $booking = $this->makeBooking('completed', ['nursery_id' => $nursery->id, 'nursery' => $nursery]);
            Review::create([
                'booking_id' => $booking->id, 'nursery_id' => $nursery->id, 'parent_id' => $booking->parent_id,
                'stars' => $stars, 'is_hidden' => $hidden,
            ]);
        }

        $this->getJson('/api/site/stats')
            ->assertOk()
            ->assertJsonPath('regions', 2)
            ->assertJsonPath('rating', 4.5);
    }

    // ---- FAQ ----

    public function test_only_active_questions_are_shown_in_their_order(): void
    {
        $make = fn (string $name, int $order, bool $active) => Faq::create([
            'question_ar' => "{$name} ar", 'question_en' => "{$name} en",
            'answer_ar' => 'a', 'answer_en' => 'a', 'sort_order' => $order, 'is_active' => $active,
        ]);
        $make('Second', 2, true);
        $make('First', 1, true);
        $make('Hidden', 0, false);

        $questions = collect($this->getJson('/api/site/faqs')->assertOk()->json('faqs'))->pluck('question_en')->all();

        $this->assertSame(['First en', 'Second en'], $questions);
    }

    // ---- contact ----

    public function test_a_visitor_can_send_a_message_and_every_admin_is_notified(): void
    {
        $admin = $this->makeUser('admin');
        $this->makeUser('admin', ['status' => 'suspended']);

        $this->postJson('/api/site/contact', [
            'name' => 'Sara', 'email' => 'sara@example.test', 'subject' => 'Hello', 'message' => 'I have a question about booking',
        ])->assertCreated();

        $message = ContactMessage::first();
        $this->assertSame('new', $message->status);
        $this->assertSame('sara@example.test', $message->email);

        $this->assertSame(1, Notification::where('type', 'new_contact_message')->count());
        $this->assertTrue(Notification::where('user_id', $admin->id)->where('link', '/admin/contact-messages')->exists());
    }

    public function test_a_contact_message_needs_a_name_a_valid_email_and_a_real_message(): void
    {
        $valid = ['name' => 'Sara', 'email' => 'sara@example.test', 'message' => 'A long enough message'];

        foreach ([
            ['name' => ''], ['email' => 'not-an-email'], ['message' => 'short'], ['message' => str_repeat('x', 2001)],
        ] as $broken) {
            $this->postJson('/api/site/contact', $broken + $valid)->assertUnprocessable();
        }

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_the_contact_form_is_limited_per_visitor(): void
    {
        $payload = ['name' => 'Sara', 'email' => 'sara@example.test', 'message' => 'A long enough message'];

        foreach (range(1, 5) as $ignored) {
            $this->postJson('/api/site/contact', $payload)->assertCreated();
        }

        $this->postJson('/api/site/contact', $payload)->assertStatus(429);
    }
}
