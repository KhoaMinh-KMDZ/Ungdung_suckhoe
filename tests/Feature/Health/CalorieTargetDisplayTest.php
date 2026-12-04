<?php

namespace Tests\Feature\Health;

use App\Models\HealthProfile;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CalorieTargetDisplayTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('profiles')]
    public function test_the_same_target_policy_applies_to_all_three_pages(int $age, float $bmr, float $target, ?float $display): void
    {
        $today = CarbonImmutable::parse('2026-12-04', 'Asia/Ho_Chi_Minh');
        $this->travelTo($today);
        $user = User::factory()->create();
        $profile = HealthProfile::factory()->for($user)->withCalculatedMetrics()->create([
            'birth_date' => $today->subYears($age)->toDateString(),
        ]);
        $profile->forceFill(['bmr' => $bmr, 'target_calories' => $target])->save();

        $this->actingAs($user);
        $profilePage = $this->get(route('health.profile.edit'))->assertOk();
        $dashboard = $this->get(route('dashboard'))->assertOk()->assertViewHas('targetCalories', fn ($value) => $value === $display);
        $meals = $this->get(route('nutrition.meal-logs.index'))->assertOk()
            ->assertViewHas('targetCalories', fn ($value) => $value === $display);

        if ($display === null) {
            $profilePage->assertSee('Chưa có mục tiêu phù hợp để hiển thị.');
            $dashboard->assertViewHas('calorieProgress', fn ($value) => $value === null)
                ->assertDontSee('aria-label="Tiến độ Calo"', false);
            $meals->assertDontSee('(mục tiêu hiện tại)');
        } else {
            $profilePage->assertSee('Ước tính để tham khảo');
            $dashboard->assertViewHas('calorieProgress', fn ($value) => $value === 0.0);
            $meals->assertSee('(mục tiêu hiện tại)');
        }

        $this->assertSame($target, (float) $profile->fresh()->target_calories);
    }

    public static function profiles(): array
    {
        return [
            'negative' => [100, 164, -303.2, null],
            'zero' => [30, 1500, 0, null],
            'low positive' => [30, 1076.5, 791.8, null],
            'under estimated BMR' => [35, 1400, 1300, null],
            'minor' => [17, 1200, 1900, null],
            'adult at age boundary' => [18, 1500, 2000, 2000.0],
        ];
    }
}
