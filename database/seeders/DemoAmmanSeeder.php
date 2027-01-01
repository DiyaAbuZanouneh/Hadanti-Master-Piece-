<?php

namespace Database\Seeders;

use App\Models\AgeGroup;
use App\Models\Area;
use App\Models\Classroom;
use App\Models\Nursery;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

// Made-up nurseries in real areas of Amman, for the demo; their owners are @demo.test accounts
class DemoAmmanSeeder extends Seeder
{
    use SeedsDemoData;

    // name, area, latitude, longitude, daily price, monthly price, pictures from public/images/kids, description
    private const NURSERIES = [
        ['غيمة صغيرة', 'عبدون', 31.9454, 35.8822, 10, 180, ['pr-21-1024x683.jpg', 'sq-01-1024x1024.jpg', 'sq-02-1024x1024.jpg'], 'ركن قراءة ولعب حر وحديقة آمنة، مع متابعة يومية للأهل.'],
        ['بيت الفراشات', 'خلدا', 31.9949, 35.8393, 8, 140, ['pr-22-1024x683.jpg', 'sq-03-1-1024x1024.jpg', 'sq-04-1024x1024.jpg'], 'أنشطة فنية وحركية وتأسيس لغوي للأطفال قبل الروضة.'],
        ['خطوات الزيتون', 'الجبيهة', 32.0256, 35.8702, 6, 110, ['pr-24-1024x893.jpg', 'sq-05-1024x1024.jpg', 'sq-06-1024x1024.jpg'], 'قريبة من الجامعة الأردنية، بدوام يناسب الأمهات العاملات.'],
        ['قوس قزح', 'الصويفية', 31.9566, 35.8616, 9, 165, ['post-04-300x200.jpg', 'sq-07-1024x1024.jpg', 'sq-08-1024x1024.jpg'], 'تعلم باللعب ومجموعات صغيرة ووجبة صحية خفيفة.'],
        ['عش العصافير', 'تلاع العلي', 31.9987, 35.8601, 7, 125, ['post-05-300x200.jpg', 'sq-02.jpg', 'sq-01-1024x1024.jpg'], 'أجواء بيتية هادئة وعناية خاصة بالرضع.'],
        ['نجمة الصباح', 'مرج الحمام', 31.8925, 35.8395, 5.5, 95, ['post-06-300x200.jpg', 'sq-04-1024x1024.jpg', 'sq-06-1024x1024.jpg'], 'برنامج يومي متوازن بين التعلم والنوم واللعب في الساحة.'],
    ];

    public function run(): void
    {
        if (User::where('email', 'amman-owner1@demo.test')->exists()) {
            $this->command?->warn('Demo Amman nurseries already exist, skipping.');

            return;
        }

        $this->call(AgeGroupSeeder::class);

        $adminId = User::where('role', 'admin')->value('id');
        $groups = AgeGroup::where('is_active', true)->orderBy('min_months')->get();

        DB::transaction(function () use ($adminId, $groups) {
            foreach (self::NURSERIES as $i => [$name, $areaName, $lat, $lng, $daily, $monthly, $pictures, $description]) {
                $n = $i + 1;
                $createdAt = now()->subDays(rand(20, 120));

                $paths = array_map(function (string $file) {
                    Storage::disk('public')->put('demo/' . $file, file_get_contents(public_path('images/kids/' . $file)));

                    return 'demo/' . $file;
                }, $pictures);

                $owner = $this->makeUser(fake('ar_SA')->name(), "amman-owner{$n}@demo.test", 'owner', $createdAt);

                $nursery = Nursery::create([
                    'owner_id'       => $owner->id,
                    'name'           => 'حضانة ' . $name,
                    'description'    => $description,
                    'phone'          => $this->phone(),
                    'address'        => $areaName . '، عمّان',
                    'region'         => 'عمّان',
                    'area_id'        => Area::where('name', $areaName)->value('id'),
                    'lat'            => $lat,
                    'lng'            => $lng,
                    'logo'           => $paths[0],
                    'period_name'    => 'الفترة الصباحية',
                    'start_time'     => '07:30',
                    'end_time'       => '15:00',
                    'daily_price'    => $daily,
                    'monthly_price'  => $monthly,
                    'status'         => 'approved',
                    'license_number' => "DEMO-LIC-{$n}",
                    'license_expiry' => now()->addYear()->toDateString(),
                    'cr_number'      => "DEMO-CR-{$n}",
                    'reviewed_by'    => $adminId,
                    'reviewed_at'    => $this->past($createdAt->copy()->addDays(2)),
                ]);
                $this->backdate($nursery, $createdAt);

                foreach ($paths as $path) {
                    $nursery->images()->create(['path' => $path]);
                }

                foreach (['فصل البراعم', 'فصل الزهور'] as $j => $className) {
                    $classroom = Classroom::create([
                        'nursery_id'   => $nursery->id,
                        'name'         => $className,
                        'age_group_id' => $groups[($i + $j) % $groups->count()]->id,
                        'capacity'     => 15,
                    ]);

                    $teacher = $this->makeUser(fake('ar_SA')->name('female'), "amman-teacher{$n}{$j}@demo.test", 'teacher', $createdAt);

                    Teacher::create([
                        'user_id'          => $teacher->id,
                        'nursery_id'       => $nursery->id,
                        'classroom_id'     => $classroom->id,
                        'specialization'   => 'تربية الطفل',
                        'qualification'    => 'بكالوريوس',
                        'years_experience' => rand(2, 10),
                        'bio'              => 'بحب الشغل مع الأطفال وبتابع تطور كل طفل مع أهله.',
                        'hire_date'        => $createdAt->toDateString(),
                        'status'           => 'active',
                    ]);
                }
            }
        });
    }
}
