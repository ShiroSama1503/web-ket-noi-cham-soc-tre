<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Dữ liệu mẫu (02 §7) — chỉ dữ liệu giả. Chạy: php artisan migrate:fresh --seed
 * DemoBookingSeeder sẽ được thêm khi có BookingService (tuần 3).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            LocationSeeder::class,
            SkillCategorySeeder::class,
            DemoAccountSeeder::class,
            WorkScheduleSeeder::class,
        ]);
    }
}
