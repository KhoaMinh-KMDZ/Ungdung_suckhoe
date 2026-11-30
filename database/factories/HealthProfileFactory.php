<?php

namespace Database\Factories;

use App\Models\HealthProfile;
use App\Models\User;
use App\Services\HealthCalculatorService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<HealthProfile> */
class HealthProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'height_cm' => 172.0,
            'current_weight_kg' => 75.0,
            'target_weight_kg' => 70.0,
            'birth_date' => '1999-05-10',
            'gender' => 'male',
            'activity_level' => 'moderate',
            'goal' => 'lose',
            'water_goal_ml' => 2500,
        ];
    }

    public function withCalculatedMetrics(): static
    {
        return $this->state(fn (array $attributes) => app(HealthCalculatorService::class)->calculate(
            (float) $attributes['height_cm'],
            (float) $attributes['current_weight_kg'],
            CarbonImmutable::parse($attributes['birth_date']),
            $attributes['gender'],
            $attributes['activity_level'],
            $attributes['goal'],
        ));
    }
}
