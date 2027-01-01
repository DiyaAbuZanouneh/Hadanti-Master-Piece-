<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // The neighbourhoods of the served city, managed by the admin
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('name_en', 100)->nullable();
            $table->timestamps();
        });

        Schema::table('nurseries', function (Blueprint $table) {
            $table->foreignId('area_id')->nullable()->constrained('areas')->restrictOnDelete();
        });

        // A starting list, the admin can change it from the panel
        $areas = [
            'عبدون' => 'Abdoun',
            'الصويفية' => 'Sweifieh',
            'الرابية' => 'Al Rabiah',
            'أم أذينة' => 'Um Uthaina',
            'الشميساني' => 'Shmeisani',
            'جبل عمّان' => 'Jabal Amman',
            'جبل اللويبدة' => 'Jabal Al Weibdeh',
            'جبل الحسين' => 'Jabal Al Hussein',
            'دير غبار' => 'Deir Ghbar',
            'دابوق' => 'Dabouq',
            'خلدا' => 'Khalda',
            'أم السماق' => 'Um Al Summaq',
            'تلاع العلي' => 'Tla Al Ali',
            'الجاردنز' => 'Gardens',
            'الجبيهة' => 'Al Jubeiha',
            'صويلح' => 'Sweileh',
            'شفا بدران' => 'Shafa Badran',
            'أبو نصير' => 'Abu Nsair',
            'طبربور' => 'Tabarbour',
            'ماركا' => 'Marka',
            'الهاشمي الشمالي' => 'Al Hashmi Al Shamali',
            'مرج الحمام' => 'Marj Al Hamam',
            'البيادر' => 'Al Bayader',
            'وادي السير' => 'Wadi Al Seer',
            'المقابلين' => 'Al Muqabalain',
        ];

        foreach ($areas as $name => $english) {
            DB::table('areas')->insert([
                'name' => $name, 'name_en' => $english, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('nurseries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('area_id');
        });

        Schema::dropIfExists('areas');
    }
};
