<?php

namespace Database\Seeders;

use App\Models\Child;
use App\Models\Nursery;
use App\Models\User;
use Illuminate\Database\Seeder;

// Dummy values for rows saved before these fields were filled; existing values are kept
class FillMissingDataSeeder extends Seeder
{
    public function run(): void
    {
        $phone = fn () => '079' . fake()->numerify('#######');

        User::whereNull('phone')->get()->each(fn (User $user) => $user->forceFill(['phone' => $phone()])->saveQuietly());

        Nursery::all()->each(function (Nursery $nursery) use ($phone) {
            $nursery->forceFill([
                'phone'       => $nursery->phone ?? $phone(),
                'address'     => $nursery->address ?? 'شارع الجامعة، عمّان',
                'lat'         => $nursery->lat ?? fake()->latitude(31.9, 32.05),
                'lng'         => $nursery->lng ?? fake()->longitude(35.83, 35.96),
                'description' => $nursery->description ?? 'بيئة آمنة ومحفّزة للأطفال مع كادر مؤهل.',
            ])->saveQuietly();
        });

        Child::whereNull('gender')->get()->each(fn (Child $child) => $child->forceFill(['gender' => fake()->randomElement(['male', 'female'])])->saveQuietly());
    }
}
