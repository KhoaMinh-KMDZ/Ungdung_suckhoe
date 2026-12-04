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
            WorkoutCatalogSeeder::class,
            MembershipPlanSeeder::class,
            // TODO(Thành): Thêm seeder dinh dưỡng và nước uống sau khi tích hợp.
        ]);
    }
}
