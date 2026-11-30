<?php

namespace Database\Seeders;

class DatabaseSeeder extends DemoSeeder
{
    protected function seedDemo(): void
    {
        $this->call([
            UserSeeder::class,
            HealthProfileSeeder::class,
            WeightLogSeeder::class,
            // TODO(Toàn): Thêm seeder tập luyện và giáo án sau khi tích hợp.
            // TODO(Thành): Thêm seeder dinh dưỡng và nước uống sau khi tích hợp.
        ]);
    }
}
