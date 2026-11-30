<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\WeightLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WeightLog> */
class WeightLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'log_date' => today()->toDateString(),
            'weight_kg' => 75.0,
            'note' => null,
        ];
    }
}
