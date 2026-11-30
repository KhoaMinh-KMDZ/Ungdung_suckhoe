<?php

namespace Database\Seeders;

use App\Services\HealthProfileService;

class HealthProfileSeeder extends DemoSeeder
{
    protected function seedDemo(): void
    {
        $profiles = app(HealthProfileService::class);

        $profiles->saveProfile($this->demoUser(4, 'an@healthapp.test'), [
            'height_cm' => 172.0,
            'current_weight_kg' => 75.0,
            'target_weight_kg' => 70.0,
            'birth_date' => '1999-05-10',
            'gender' => 'male',
            'activity_level' => 'moderate',
            'goal' => 'lose',
            'water_goal_ml' => 2500,
        ], null);

        $profiles->saveProfile($this->demoUser(5, 'binh@healthapp.test'), [
            'height_cm' => 160.0,
            'current_weight_kg' => 52.0,
            'target_weight_kg' => 55.0,
            'birth_date' => '2002-03-20',
            'gender' => 'female',
            'activity_level' => 'light',
            'goal' => 'gain',
            'water_goal_ml' => 2000,
        ], null);

        $profiles->saveProfile($this->demoUser(6, 'chi@healthapp.test'), [
            'height_cm' => 165.0,
            'current_weight_kg' => 58.0,
            'target_weight_kg' => 58.0,
            'birth_date' => '1995-08-01',
            'gender' => 'female',
            'activity_level' => 'moderate',
            'goal' => 'maintain',
            'water_goal_ml' => 2000,
        ], null);
    }
}
