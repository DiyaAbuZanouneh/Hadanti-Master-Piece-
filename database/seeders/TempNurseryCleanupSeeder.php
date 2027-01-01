<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

// Removes the temporary nurseries and teachers, and nothing else. Delete this file once it has run
class TempNurseryCleanupSeeder extends Seeder
{
    public function run(): void
    {
        // deleting the owners takes their nurseries and classrooms with them, and the teachers share the same ending
        $count = User::where('email', 'like', '%@temp.ghiras.test')->delete();

        $this->command?->info("Removed {$count} temporary accounts and everything they own.");
    }
}
