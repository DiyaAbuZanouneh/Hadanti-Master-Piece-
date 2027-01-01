<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email'=>'admin@gmail.com'],
            [
                'name'=> 'Admin',
                'password_hash'=> 'admin123',
                'role' => 'admin',
                'phone'=> '0790000000',
                'status'=> 'active',
                'email_verified_at' => now(),
            ]
        );
    }
}