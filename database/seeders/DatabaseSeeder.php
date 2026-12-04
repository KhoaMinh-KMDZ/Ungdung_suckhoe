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
            WorkoutPlanDemoSeeder::class,
            MembershipPlanSeeder::class,
            FoodSeeder::class,
            ArticleDemoSeeder::class,
        ]);
    }
}
