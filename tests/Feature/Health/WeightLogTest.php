<?php

namespace Tests\Feature\Health;

use App\Models\HealthProfile;
use App\Models\User;
use App\Models\WeightLog;
use App\Services\HealthCalculatorService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class WeightLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-11-30 18:30', 'UTC'));
    }

    public function test_index_separates_the_paginated_table_from_the_90_point_private_chart(): void
    {
        $user = User::factory()->create();
        HealthProfile::factory()->for($user)->create();
        $today = CarbonImmutable::today('Asia/Ho_Chi_Minh');

        for ($offset = 0; $offset < 95; $offset++) {
            WeightLog::factory()->for($user)->create([
                'log_date' => $today->subDays($offset),
                'weight_kg' => 70 + $offset / 10,
                'note' => "own measurement {$offset}",
            ]);
        }

        WeightLog::factory()->create(['log_date' => $today, 'weight_kg' => 130, 'note' => 'private measurement of another user']);
        $this->actingAs($user)->get(route('health.weights.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('class="page-link"', false)
            ->assertSee('data-target="70"', false)
            ->assertDontSee('private measurement of another user')
            ->assertViewHas('weights', fn ($page) => $page->count() === 10
                && $page->total() === 95
                && $page->first()->log_date->toDateString() === $today->subDays(10)->toDateString()
                && $page->last()->log_date->toDateString() === $today->subDays(19)->toDateString())
            ->assertViewHas('chartLogs', fn ($chart) => $chart->count() === 90
                && $chart->first()->log_date->toDateString() === $today->subDays(89)->toDateString()
                && $chart->last()->log_date->toDateString() === $today->toDateString()
                && ! $chart->contains('weight_kg', '130.0'))
            ->assertViewHas('summary', fn ($summary) => $summary['target_weight'] === '70.0'
                && $summary['delta'] === -0.1);

        $this->get(route('health.weights.index', ['from' => '2026-11-29', 'to' => '2026-11-30']))
            ->assertOk()
            ->assertViewHas('weights', fn ($page) => $page->total() === 2)
            ->assertViewHas('chartLogs', fn ($chart) => $chart->count() === 2);
    }

    public function test_invalid_filters_return_to_the_index_and_show_errors(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('health.weights.index', ['from' => '2026-11-30', 'to' => '2026-11-25']))
            ->assertRedirect(route('health.weights.index'))->assertSessionHasErrors('to');

        $this->get(route('health.weights.index'))->assertOk()
            ->assertSee('Ngày kết thúc phải từ ngày bắt đầu trở đi.');

        $this->get(route('health.weights.index', ['from' => ['malformed']]))
            ->assertRedirect(route('health.weights.index'))->assertSessionHasErrors('from');
    }

    public function test_weight_can_be_recorded_before_creating_a_profile(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('health.weights.store'), [
            'log_date' => '2026-12-01', 'weight_kg' => '75.5',
        ])->assertRedirect(route('health.weights.index'))->assertSessionHas('success');

        $this->assertDatabaseCount('health_profiles', 0);
        $this->get(route('health.weights.index'))->assertOk()
            ->assertSee('Tạo hồ sơ sức khỏe')
            ->assertSee('data-target=""', false)
            ->assertViewHas('summary', fn ($summary) => (float) $summary['latest_weight'] === 75.5);

        $this->delete(route('health.weights.destroy', $user->weightLogs()->sole()))
            ->assertRedirect(route('health.weights.index'));
        $this->assertDatabaseCount('weight_logs', 0);
        $this->assertDatabaseCount('health_profiles', 0);
    }

    public function test_updating_a_day_keeps_exactly_one_date_only_row_per_user(): void
    {
        $user = User::factory()->create();
        $other = WeightLog::factory()->create(['log_date' => '2026-12-01', 'weight_kg' => 85]);
        $this->actingAs($user)->post(route('health.weights.store'), [
            'log_date' => '2026-12-01', 'weight_kg' => '20', 'note' => 'First measurement',
            'user_id' => $other->user_id,
        ])->assertRedirect(route('health.weights.index'))->assertSessionHasNoErrors();

        $log = $user->weightLogs()->sole();
        $this->assertSame('20.0', $log->weight_kg);

        $this->post(route('health.weights.store'), [
            'log_date' => '2026-12-01', 'weight_kg' => '300', 'note' => '  ',
        ])->assertRedirect(route('health.weights.index'));

        $stored = DB::table('weight_logs')->where('user_id', $user->id)->sole();
        $this->assertSame($log->id, $stored->id);
        $this->assertSame('2026-12-01', $stored->log_date);
        $this->assertNull($stored->note);
        $this->assertSame('300.0', $log->fresh()->weight_kg);
        $this->assertSame('85.0', $other->fresh()->weight_kg);
        $this->assertDatabaseCount('weight_logs', 2);
    }

    #[DataProvider('invalidWeights')]
    public function test_invalid_logs_are_rejected(string $field, mixed $value): void
    {
        $this->actingAs(User::factory()->create())->from(route('health.weights.index'))
            ->post(route('health.weights.store'), array_replace([
                'log_date' => '2026-12-01', 'weight_kg' => '72.5',
            ], [$field => $value]))
            ->assertRedirect(route('health.weights.index'))
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('weight_logs', 0);
    }

    public static function invalidWeights(): array
    {
        return [
            ['log_date', '2026-12-02'], ['log_date', '1899-12-31'], ['log_date', '2026-11-31'],
            ['weight_kg', '19.9'], ['weight_kg', '300.1'], ['weight_kg', '70.55'],
            ['note', str_repeat('x', 256)], ['note', ['bad']],
        ];
    }

    public function test_only_changes_to_the_latest_measurement_update_the_profile(): void
    {
        $user = User::factory()->create();
        $profile = HealthProfile::factory()->for($user)->withCalculatedMetrics()->create();
        $this->actingAs($user);

        $this->record('2026-11-29', '74');
        $this->record('2026-12-01', '75');
        $expected = ['75.0', '25.4', '1695.0', '2627.3', '2127.3'];

        $this->record('2026-11-29', '76');
        $this->assertSame($expected, $this->metrics($profile->fresh()));
        $this->get(route('health.weights.index'))->assertViewHas('chartLogs', fn ($points) => $points->first()->weight_kg === '76.0');

        $this->record('2026-12-01', '79');
        $this->assertSame(['79.0', '26.7', '1735.0', '2689.3', '2189.3'], $this->metrics($profile->fresh()));

        $this->record('2026-11-25', '88');
        $this->remove($user, '2026-11-25');
        $this->assertSame(['79.0', '26.7', '1735.0', '2689.3', '2189.3'], $this->metrics($profile->fresh()));

        $this->remove($user, '2026-12-01');
        $fallback = ['76.0', '25.7', '1705.0', '2642.8', '2142.8'];
        $this->assertSame($fallback, $this->metrics($profile->fresh()));

        $this->remove($user, '2026-11-29');
        $this->assertSame($fallback, $this->metrics($profile->fresh()));
        $response = $this->get(route('health.profile.edit'))->assertOk();
        $this->assertDoesNotMatchRegularExpression('/<input[^>]+name="current_weight_kg"[^>]+readonly/', $response->getContent());

        $this->put(route('health.profile.update'), [
            'height_cm' => '172.0', 'current_weight_kg' => '75.0', 'target_weight_kg' => '70.0',
            'birth_date' => '1999-05-10', 'gender' => 'male', 'activity_level' => 'moderate',
            'goal' => 'lose', 'water_goal_ml' => '2500',
        ])->assertRedirect(route('health.profile.edit'))->assertSessionHasNoErrors();

        $this->assertSame($expected, $this->metrics($profile->fresh()));
    }

    public function test_guests_and_nonowners_cannot_modify_someone_elses_logs(): void
    {
        $log = WeightLog::factory()->create();
        $this->get(route('health.weights.index'))->assertRedirect(route('login'));
        $this->post(route('health.weights.store'))->assertRedirect(route('login'));
        $this->delete(route('health.weights.destroy', $log))->assertRedirect(route('login'));

        foreach ([User::factory()->create(), User::factory()->admin()->create()] as $nonowner) {
            $this->assertTrue(Gate::forUser($nonowner)->denies('update', $log));
            $this->assertTrue(Gate::forUser($nonowner)->denies('delete', $log));
            $this->actingAs($nonowner)->delete(route('health.weights.destroy', $log))->assertForbidden();
        }

        $this->assertTrue(Gate::forUser($log->user)->allows('update', $log));
        $this->assertTrue(Gate::forUser($log->user)->allows('delete', $log));
        $this->actingAs($log->user)->delete(route('health.weights.destroy', 999999))->assertNotFound();
        $this->assertModelExists($log);
    }

    public function test_a_calculation_error_rolls_back_log_creation_and_deletion(): void
    {
        $user = User::factory()->create();
        $profile = HealthProfile::factory()->for($user)->withCalculatedMetrics()->create();
        WeightLog::factory()->for($user)->create(['weight_kg' => 73, 'log_date' => '2026-11-29']);
        $current = WeightLog::factory()->for($user)->create(['weight_kg' => 75, 'log_date' => '2026-11-30']);
        $expected = $this->metrics($profile);
        $this->mock(HealthCalculatorService::class)->shouldReceive('calculate')->twice()
            ->andThrow(new RuntimeException('Test calculator error'));

        $this->actingAs($user)->post(route('health.weights.store'), [
            'log_date' => '2026-12-01', 'weight_kg' => 76,
        ])->assertServerError();

        $this->assertDatabaseMissing('weight_logs', ['user_id' => $user->id, 'log_date' => '2026-12-01']);
        $this->assertSame($expected, $this->metrics($profile->fresh()));

        $this->delete(route('health.weights.destroy', $current))->assertServerError();
        $this->assertModelExists($current);
        $this->assertSame($expected, $this->metrics($profile->fresh()));
    }

    private function record(string $date, string $weight): void
    {
        $this->post(route('health.weights.store'), ['log_date' => $date, 'weight_kg' => $weight])
            ->assertRedirect(route('health.weights.index'))->assertSessionHasNoErrors();
    }

    private function remove(User $user, string $date): void
    {
        $log = $user->weightLogs()->where('log_date', $date)->sole();
        $this->delete(route('health.weights.destroy', $log))->assertRedirect(route('health.weights.index'));
    }

    private function metrics(HealthProfile $profile): array
    {
        return [$profile->current_weight_kg, $profile->bmi, $profile->bmr, $profile->tdee, $profile->target_calories];
    }
}
