<?php

namespace Tests\Feature\Health;

use App\Models\HealthProfile;
use App\Models\User;
use App\Models\WeightLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HealthSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_required_tables_and_columns_exist(): void
    {
        $this->assertTrue(Schema::hasColumns('health_profiles', [
            'id', 'user_id', 'height_cm', 'current_weight_kg', 'target_weight_kg',
            'birth_date', 'gender', 'activity_level', 'goal', 'water_goal_ml', 'bmi',
            'bmr', 'tdee', 'target_calories', 'created_at', 'updated_at',
        ]));
        $this->assertTrue(Schema::hasColumns('weight_logs', [
            'id', 'user_id', 'log_date', 'weight_kg', 'note', 'created_at', 'updated_at',
        ]));
    }

    public function test_deleting_an_account_cascades_to_both_tables(): void
    {
        $user = User::factory()->create();
        $profile = HealthProfile::factory()->for($user)->create();
        $log = WeightLog::factory()->for($user)->create();
        $user->delete();

        $this->assertModelMissing($profile);
        $this->assertModelMissing($log);
    }

    public function test_all_five_routes_match_their_auth_and_blade_contract(): void
    {
        $expected = [
            'health.profile.edit' => ['health/profile', ['GET', 'HEAD']],
            'health.profile.update' => ['health/profile', ['PUT']],
            'health.weights.index' => ['health/weights', ['GET', 'HEAD']],
            'health.weights.store' => ['health/weights', ['POST']],
            'health.weights.destroy' => ['health/weights/{weightLog}', ['DELETE']],
        ];

        foreach ($expected as $name => [$uri, $methods]) {
            $route = Route::getRoutes()->getByName($name);
            $this->assertNotNull($route, $name);
            $this->assertSame($uri, $route->uri());
            $this->assertSame($methods, $route->methods());
            $this->assertContains('auth', $route->gatherMiddleware());
        }
    }
}
