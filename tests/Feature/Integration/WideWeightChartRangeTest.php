<?php

namespace Tests\Feature\Integration;

use App\Models\User;
use App\Models\WeightLog;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WideWeightChartRangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_wide_date_filter_returns_only_the_latest_90_chart_points_in_ascending_order(): void
    {
        $today = CarbonImmutable::parse('2026-12-01 09:00', 'Asia/Ho_Chi_Minh');
        $this->travelTo($today);
        $member = User::factory()->create();

        for ($days = 0; $days < 110; $days++) {
            WeightLog::factory()->for($member)->create([
                'log_date' => $today->subDays($days)->toDateString(),
                'weight_kg' => 70 + $days / 10,
            ]);
        }

        $response = $this->actingAs($member)->get(route('health.weights.index', [
            'from' => $today->subDays(100)->toDateString(),
            'to' => $today->subDays(5)->toDateString(),
        ]))->assertOk();

        $points = $response->viewData('chartLogs');
        $expected = array_map(fn (int $days) => $today->subDays($days)->toDateString(), range(94, 5));

        $this->assertCount(90, $points);
        $this->assertSame($expected, $points->map(fn (WeightLog $log) => $log->log_date->toDateString())->all());
        $this->assertSame(96, $response->viewData('weights')->total());
    }
}
