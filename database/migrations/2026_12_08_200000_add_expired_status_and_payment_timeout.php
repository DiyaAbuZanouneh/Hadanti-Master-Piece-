<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->enum('status', ['pending', 'accepted', 'rejected', 'paid', 'cancelled', 'completed', 'expired'])
                ->default('pending')
                ->change();
        });

        Schema::table('commission_settings', function (Blueprint $table) {
            // Three days to pay an accepted booking
            $table->unsignedSmallInteger('payment_timeout_hours')->default(72)->after('default_rate');
        });
    }

    public function down(): void
    {
        // The old column has no "expired" value
        DB::table('bookings')->where('status', 'expired')->update(['status' => 'cancelled']);

        Schema::table('bookings', function (Blueprint $table) {
            $table->enum('status', ['pending', 'accepted', 'rejected', 'paid', 'cancelled', 'completed'])
                ->default('pending')
                ->change();
        });

        Schema::table('commission_settings', function (Blueprint $table) {
            $table->dropColumn('payment_timeout_hours');
        });
    }
};
