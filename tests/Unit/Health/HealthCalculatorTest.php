<?php

namespace Tests\Unit\Health;

use App\Services\HealthCalculatorService;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HealthCalculatorTest extends TestCase
{
    #[DataProvider('sqlExamples')]
    public function test_sql_examples_match_all_four_calculations(array $input, array $expected): void
    {
        [$height, $weight, $birthDate, $gender, $activity, $goal] = $input;
        $metrics = (new HealthCalculatorService)->calculate(
            $height, $weight, CarbonImmutable::parse($birthDate), $gender, $activity, $goal,
            CarbonImmutable::parse('2026-12-01', 'Asia/Ho_Chi_Minh'),
        );

        $this->assertSame($expected, array_values($metrics));
    }

    public static function sqlExamples(): array
    {
        return [
            'An' => [[172.0, 75.0, '1999-05-10', 'male', 'moderate', 'lose'], [25.4, 1695.0, 2627.3, 2127.3]],
            'Bình' => [[160.0, 52.0, '2002-03-20', 'female', 'light', 'gain'], [20.3, 1239.0, 1703.6, 2003.6]],
            'Chi' => [[165.0, 58.0, '1995-08-01', 'female', 'moderate', 'maintain'], [21.3, 1295.3, 2007.7, 2007.7]],
        ];
    }

    #[DataProvider('activityLevels')]
    public function test_activity_factors(string $level, float $expected): void
    {
        $metrics = (new HealthCalculatorService)->calculate(
            172, 75, CarbonImmutable::parse('1999-05-10'), 'male', $level, 'maintain',
            CarbonImmutable::parse('2026-12-01', 'Asia/Ho_Chi_Minh'),
        );

        $this->assertSame($expected, $metrics['tdee']);
        $this->assertSame($expected, $metrics['target_calories']);
    }

    public static function activityLevels(): array
    {
        return [
            ['sedentary', 2034.0],
            ['light', 2330.6],
            ['moderate', 2627.3],
            ['active', 2923.9],
            ['very_active', 3220.5],
        ];
    }

    #[DataProvider('bmiBoundaries')]
    public function test_labels_use_the_rounded_bmi(float $weight, float $rounded, string $label): void
    {
        $calculator = new HealthCalculatorService;
        $metrics = $calculator->calculate(
            200, $weight, CarbonImmutable::parse('1999-05-10'), 'male', 'moderate', 'maintain',
            CarbonImmutable::parse('2026-12-01', 'Asia/Ho_Chi_Minh'),
        );

        $this->assertSame($rounded, $metrics['bmi']);
        $this->assertSame($label, $calculator->classifyBmi($metrics['bmi']));
    }

    public static function bmiBoundaries(): array
    {
        return [
            [73.7, 18.4, 'Thiếu cân'], [73.8, 18.5, 'Bình thường'],
            [99.7, 24.9, 'Bình thường'], [99.8, 25.0, 'Thừa cân'],
            [119.7, 29.9, 'Thừa cân'], [119.8, 30.0, 'Béo phì'],
        ];
    }

    public function test_age_changes_on_the_local_birthday(): void
    {
        $calculator = new HealthCalculatorService;
        $birthDate = CarbonImmutable::parse('1999-05-10');

        $before = $calculator->calculate(
            172, 75, $birthDate, 'male', 'moderate', 'lose',
            CarbonImmutable::parse('2026-05-09 16:59:59', 'UTC'),
        );
        $birthday = $calculator->calculate(
            172, 75, $birthDate, 'male', 'moderate', 'lose',
            CarbonImmutable::parse('2026-05-09 17:00:00', 'UTC'),
        );

        $this->assertSame(1700.0, $before['bmr']);
        $this->assertSame(1695.0, $birthday['bmr']);
    }

    public function test_goal_uses_the_sql_adjustment_without_a_floor(): void
    {
        $metrics = (new HealthCalculatorService)->calculate(
            150, 45, CarbonImmutable::parse('1966-01-01'), 'female', 'sedentary', 'lose',
            CarbonImmutable::parse('2026-12-01', 'Asia/Ho_Chi_Minh'),
        );

        $this->assertSame(1111.8, $metrics['tdee']);
        $this->assertSame(611.8, $metrics['target_calories']);
    }

    public function test_existing_formula_can_return_a_negative_target_at_the_profile_boundaries(): void
    {
        $reference = CarbonImmutable::parse('2026-12-01', 'Asia/Ho_Chi_Minh');
        $results = (new HealthCalculatorService)->calculate(
            100, 20, $reference->subYears(100), 'female', 'sedentary', 'lose', $reference,
        );

        $this->assertSame(164.0, $results['bmr']);
        $this->assertSame(196.8, $results['tdee']);
        $this->assertSame(-303.2, $results['target_calories']);
    }

}
