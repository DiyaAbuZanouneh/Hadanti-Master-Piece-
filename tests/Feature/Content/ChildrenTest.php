<?php

namespace Tests\Feature\Content;

use App\Models\AgeGroup;
use App\Models\Child;
use App\Models\Classroom;
use App\Services\CloudImages;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\Support\FakeCloudImages;
use Tests\Support\Scenario;
use Tests\TestCase;

class ChildrenTest extends TestCase
{
    use RefreshDatabase, Scenario;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-10 10:00:00');
    }

    private function fakeImages(): FakeCloudImages
    {
        $fake = new FakeCloudImages();
        $this->instance(CloudImages::class, $fake);

        return $fake;
    }

    public function test_a_parent_adds_a_child_that_belongs_to_them(): void
    {
        $parent = $this->makeUser('parent');
        $other = $this->makeUser('parent');
        Sanctum::actingAs($parent);

        $this->postJson('/api/parent/children', [
            'name' => 'Omar', 'birth_date' => '2024-03-01', 'gender' => 'male', 'parent_id' => $other->id,
        ])->assertCreated();

        $child = Child::first();
        $this->assertSame($parent->id, $child->parent_id);
        $this->assertSame('Omar', $child->name);
    }

    public function test_the_child_form_is_checked(): void
    {
        Sanctum::actingAs($this->makeUser('parent'));

        $this->postJson('/api/parent/children', ['birth_date' => '2024-03-01'])->assertStatus(422);
        $this->postJson('/api/parent/children', ['name' => 'X', 'birth_date' => '2099-01-01'])->assertStatus(422);
        $this->postJson('/api/parent/children', ['name' => 'X', 'birth_date' => '01/03/2024'])->assertStatus(422);
        $this->postJson('/api/parent/children', ['name' => 'X', 'birth_date' => '2024-03-01', 'gender' => 'other'])->assertStatus(422);
    }

    public function test_the_list_holds_only_my_children_sorted_by_name(): void
    {
        $parent = $this->makeUser('parent');
        $this->makeChild($parent, ['name' => 'Zaid']);
        $this->makeChild($parent, ['name' => 'Amal']);
        $this->makeChild($this->makeUser('parent'), ['name' => 'Stranger']);
        Sanctum::actingAs($parent);

        $this->getJson('/api/parent/children')
            ->assertOk()
            ->assertJsonCount(2, 'children')
            ->assertJsonPath('children.0.name', 'Amal');
    }

    public function test_a_child_is_edited(): void
    {
        $parent = $this->makeUser('parent');
        $child = $this->makeChild($parent);
        Sanctum::actingAs($parent);

        $this->putJson("/api/parent/children/{$child->id}", [
            'name' => 'Renamed', 'birth_date' => $child->birth_date->toDateString(), 'notes' => 'Allergy',
        ])->assertOk();

        $this->assertSame('Renamed', $child->fresh()->name);
        $this->assertSame('Allergy', $child->fresh()->notes);
    }

    public function test_a_new_birth_date_that_no_longer_fits_the_booked_classroom_is_refused(): void
    {
        $nursery = $this->makeNursery();
        $toddlers = AgeGroup::create(['name' => 'Toddlers', 'min_months' => 24, 'max_months' => 48, 'is_active' => true]);
        $room = Classroom::create(['nursery_id' => $nursery->id, 'name' => 'T', 'age_group_id' => $toddlers->id, 'capacity' => 5]);
        $booking = $this->makeBooking('paid', ['nursery' => $nursery, 'classroom_id' => $room->id, 'start_date' => '2026-12-20']);
        $child = $booking->child;
        Sanctum::actingAs($booking->parent);

        $this->putJson("/api/parent/children/{$child->id}", ['name' => 'Kid', 'birth_date' => '2026-06-01'])
            ->assertStatus(409)
            ->assertJsonPath('code', 'birth_date_conflict');

        $this->assertSame($child->birth_date->toDateString(), $child->fresh()->birth_date->toDateString());
    }

    public function test_a_birth_date_that_still_fits_is_accepted(): void
    {
        $booking = $this->makeBooking('paid', ['start_date' => '2026-12-20']);
        Sanctum::actingAs($booking->parent);

        $this->putJson("/api/parent/children/{$booking->child_id}", ['name' => 'Kid', 'birth_date' => '2022-01-01'])->assertOk();
    }

    public function test_a_child_without_active_bookings_is_deleted_softly(): void
    {
        $parent = $this->makeUser('parent');
        $child = $this->makeChild($parent);
        Sanctum::actingAs($parent);

        $this->deleteJson("/api/parent/children/{$child->id}")->assertOk();

        $this->assertNull(Child::find($child->id));
        $this->assertNotNull(Child::withTrashed()->find($child->id));
        $this->getJson('/api/parent/children')->assertJsonCount(0, 'children');
    }

    public function test_a_child_with_a_live_booking_cannot_be_deleted(): void
    {
        foreach (['pending', 'accepted', 'paid'] as $status) {
            $booking = $this->makeBooking($status, ['start_date' => '2026-12-20']);
            Sanctum::actingAs($booking->parent);

            $this->deleteJson("/api/parent/children/{$booking->child_id}")
                ->assertStatus(409)
                ->assertJsonPath('code', 'has_active_bookings');

            $this->assertNotNull(Child::find($booking->child_id), "child with a {$status} booking was deleted");
        }
    }

    public function test_a_child_whose_bookings_are_over_can_be_deleted_and_history_keeps_the_name(): void
    {
        $booking = $this->makeBooking('completed', ['start_date' => '2026-11-01']);
        Sanctum::actingAs($booking->parent);

        $this->deleteJson("/api/parent/children/{$booking->child_id}")->assertOk();

        $this->assertSame($booking->child->name, $booking->fresh()->child->name);
    }

    public function test_a_photo_is_stored_and_the_old_one_is_removed(): void
    {
        $fake = $this->fakeImages();
        $parent = $this->makeUser('parent');
        $child = $this->makeChild($parent);
        Sanctum::actingAs($parent);

        $this->postJson("/api/parent/children/{$child->id}/photo", ['photo' => $this->fakePicture('a.png')])->assertOk();
        $first = $child->fresh()->photo;
        $this->assertSame($fake->uploaded[0], $first);

        $this->postJson("/api/parent/children/{$child->id}/photo", ['photo' => $this->fakePicture('b.png')])->assertOk();

        $this->assertSame([$first], $fake->deleted);
        $this->assertSame($fake->uploaded[1], $child->fresh()->photo);
    }

    public function test_only_small_pictures_are_accepted(): void
    {
        $this->fakeImages();
        $parent = $this->makeUser('parent');
        $child = $this->makeChild($parent);
        Sanctum::actingAs($parent);

        $this->postJson("/api/parent/children/{$child->id}/photo", ['photo' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])->assertStatus(422);
        $this->postJson("/api/parent/children/{$child->id}/photo", ['photo' => $this->fakePicture('big.png', 3000)])->assertStatus(422);
        $this->postJson("/api/parent/children/{$child->id}/photo", [])->assertStatus(422);
    }

    public function test_removing_a_photo_clears_it(): void
    {
        $fake = $this->fakeImages();
        $parent = $this->makeUser('parent');
        $child = $this->makeChild($parent, ['photo' => 'https://res.cloudinary.test/image/upload/v1/x/1.jpg']);
        Sanctum::actingAs($parent);

        $this->deleteJson("/api/parent/children/{$child->id}/photo")->assertOk();

        $this->assertNull($child->fresh()->photo);
        $this->assertCount(1, $fake->deleted);
    }
}
