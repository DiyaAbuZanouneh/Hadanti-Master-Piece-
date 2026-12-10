<?php

namespace Tests\Support;

use App\Models\AgeGroup;
use App\Models\Booking;
use App\Models\CancellationPolicy;
use App\Models\Child;
use App\Models\Classroom;
use App\Models\Nursery;
use App\Models\Payment;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;

// Builds the rows a test needs, so each test reads as the story it checks
trait Scenario
{
    private int $sequence = 0;

    protected function makeUser(string $role = 'parent', array $overrides = []): User
    {
        $this->sequence++;

        return User::create($overrides + [
            'name'              => ucfirst($role) . ' ' . $this->sequence,
            'email'             => "{$role}{$this->sequence}@example.test",
            'email_verified_at' => now(),
            'password_hash'     => 'password',
            'role'              => $role,
            'status'            => 'active',
        ]);
    }

    protected function makeNursery(?User $owner = null, array $overrides = []): Nursery
    {
        $owner ??= $this->makeUser('owner');

        return Nursery::create($overrides + [
            'owner_id'      => $owner->id,
            'name'          => 'Sunshine Nursery ' . $owner->id,
            'region'        => 'Amman',
            'start_time'    => '08:00',
            'end_time'      => '14:00',
            'daily_price'   => 10,
            'monthly_price' => 100,
            'status'        => 'approved',
            'license_expiry' => now()->addYear()->toDateString(),
        ]);
    }

    protected function makeClassroom(Nursery $nursery, int $capacity = 5): Classroom
    {
        $group = AgeGroup::firstOrCreate(
            ['name' => 'All ages'],
            ['min_months' => 0, 'max_months' => 120, 'is_active' => true]
        );

        return Classroom::create([
            'nursery_id'   => $nursery->id,
            'name'         => 'Room ' . ++$this->sequence,
            'age_group_id' => $group->id,
            'capacity'     => $capacity,
        ]);
    }

    protected function makeChild(User $parent, array $overrides = []): Child
    {
        return Child::create($overrides + [
            'parent_id'  => $parent->id,
            'name'       => 'Child ' . ++$this->sequence,
            'birth_date' => now()->subYears(3)->toDateString(),
        ]);
    }

    // A real 1x1 picture: the test machine may have no GD, which UploadedFile::fake()->image() needs
    protected function fakePicture(string $name = 'photo.png', int $extraKilobytes = 0): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, $png . str_repeat("\0", $extraKilobytes * 1024));
    }

    // A teacher account working in the nursery, optionally with a classroom
    protected function makeTeacher(Nursery $nursery, ?Classroom $room = null, array $userOverrides = []): User
    {
        $user = $this->makeUser('teacher', $userOverrides);

        Teacher::create([
            'user_id'      => $user->id,
            'nursery_id'   => $nursery->id,
            'classroom_id' => $room?->id,
            'status'       => 'active',
        ]);

        return $user->refresh();
    }

    // A booking with its nursery, classroom and child; the parent is on ->parent_id
    protected function makeBooking(string $status = 'accepted', array $overrides = []): Booking
    {
        $parent = $overrides['parent'] ?? $this->makeUser('parent');
        unset($overrides['parent']);

        $nursery = $overrides['nursery'] ?? $this->makeNursery();
        unset($overrides['nursery']);

        $classroom = $this->makeClassroom($nursery);
        $child = $this->makeChild($parent);

        $start = $overrides['start_date'] ?? now('Asia/Amman')->addDays(10)->toDateString();
        $type = $overrides['type'] ?? 'daily';
        $end = $type === 'monthly'
            ? Carbon::parse($start)->addMonthNoOverflow()->subDay()->toDateString()
            : $start;

        return Booking::create($overrides + [
            'parent_id'       => $parent->id,
            'child_id'        => $child->id,
            'nursery_id'      => $nursery->id,
            'classroom_id'    => $classroom->id,
            'type'            => $type,
            'start_date'      => $start,
            'end_date'        => $end,
            'price'           => 10,
            'commission_rate' => 10,
            'status'          => $status,
            'accepted_at'     => now(),
        ]);
    }

    // A payment already taken by Stripe: 10 JOD is 1410 cents
    protected function makePaidPayment(Booking $booking, float $amount = 10, array $overrides = []): Payment
    {
        $this->sequence++;

        return Payment::create($overrides + [
            'booking_id'   => $booking->id,
            'amount'       => $amount,
            'type'         => 'payment',
            'status'       => 'paid',
            'gateway_ref'  => 'cs_test_' . $this->sequence,
            'gateway_data' => [
                'payment_intent' => 'pi_test_' . $this->sequence,
                'amount_cents'   => (int) round($amount * 141),
            ],
        ]);
    }

    protected function makePendingPayment(Booking $booking, float $amount = 10, string $session = 'cs_test_pending'): Payment
    {
        return Payment::create([
            'booking_id'  => $booking->id,
            'amount'      => $amount,
            'type'        => 'payment',
            'status'      => 'pending',
            'gateway_ref' => $session,
        ]);
    }

    protected function setPolicy(int $fullDays = 7, float $partialPercent = 50): CancellationPolicy
    {
        $policy = CancellationPolicy::current();
        $policy->update(['full_refund_days' => $fullDays, 'partial_refund_percent' => $partialPercent]);

        return $policy->fresh();
    }
}
