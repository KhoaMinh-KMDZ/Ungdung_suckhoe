<?php

namespace App\Services;

use Carbon\CarbonImmutable;

class HealthCalculatorService
{
    /**
     * @return array{bmi: float, bmr: float, tdee: float, target_calories: float}
     */
    public function calculate(
        float $heightCm,
        float $weightKg,
        CarbonImmutable $birthDate,
        string $gender,
        string $activityLevel,
        string $goal,
        ?CarbonImmutable $referenceDate = null,
    ): array {
        $today = ($referenceDate ?? CarbonImmutable::now())->setTimezone('Asia/Ho_Chi_Minh')->startOfDay();
        $birthday = CarbonImmutable::parse($birthDate->toDateString(), $today->getTimezone());
        $age = $birthday->diff($today)->y;

        $bmi = round($weightKg / ($heightCm / 100) ** 2, 1, PHP_ROUND_HALF_UP);
        $bmr = round(10 * $weightKg + 6.25 * $heightCm - 5 * $age + match ($gender) {
            'male' => 5,
            'female' => -161,
        }, 1, PHP_ROUND_HALF_UP);
        $activityFactor = match ($activityLevel) {
            'sedentary' => 1.2,
            'light' => 1.375,
            'moderate' => 1.55,
            'active' => 1.725,
            'very_active' => 1.9,
        };
        $tdee = round($bmr * $activityFactor, 1, PHP_ROUND_HALF_UP);
        $adjustment = match ($goal) {
            'lose' => -500,
            'maintain' => 0,
            'gain' => 300,
        };

        return [
            'bmi' => $bmi,
            'bmr' => $bmr,
            'tdee' => $tdee,
            'target_calories' => round($tdee + $adjustment, 1, PHP_ROUND_HALF_UP),
        ];
    }

    public function classifyBmi(float $roundedBmi): string
    {
        // Keep BMI classification usable outside a booted Laravel application.
        static $labels;
        $labels ??= (require __DIR__.'/../../lang/vi/khoa_health.php')['bmi'];

        return match (true) {
            $roundedBmi < 18.5 => $labels['underweight'],
            $roundedBmi < 25 => $labels['normal'],
            $roundedBmi < 30 => $labels['overweight'],
            default => $labels['obese'],
        };
    }
}
