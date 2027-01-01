<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// The ways of paying shown on the pricing page. is_available = false reads "coming soon"
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('name_en', 100);
            $table->string('description', 255)->nullable();
            $table->string('description_en', 255)->nullable();
            $table->boolean('is_available')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $rows = [
            ['بطاقة بنكية', 'Bank card', 'Visa أو Mastercard، دفع آمن أونلاين.', 'Visa or Mastercard, paid securely online.', true],
            ['المحافظ الإلكترونية', 'Mobile wallets', 'الدفع من محفظتك على الموبايل.', 'Pay from the wallet on your phone.', false],
            ['كليك (CliQ)', 'CliQ', 'تحويل فوري من حسابك البنكي.', 'An instant transfer from your bank account.', false],
        ];

        foreach ($rows as $order => [$name, $nameEn, $description, $descriptionEn, $available]) {
            DB::table('payment_methods')->insert([
                'name'           => $name,
                'name_en'        => $nameEn,
                'description'    => $description,
                'description_en' => $descriptionEn,
                'is_available'   => $available,
                'sort_order'     => $order + 1,
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
