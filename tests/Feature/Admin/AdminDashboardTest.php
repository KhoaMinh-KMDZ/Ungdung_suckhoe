<?php

namespace Tests\Feature\Admin;

use App\Models\Exercise;
use App\Models\User;
use App\Services\AdminDashboardStats;
use Database\Seeders\WorkoutCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_accounts_include_locked_roles_and_show_zero_for_an_absent_role(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create();
        User::factory()->create();
        User::factory()->inactive()->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', [
                'total_users' => 2,
                'total_coaches' => 0,
                'total_workout_logs' => 0,
                'active_premium' => 0,
            ])
            ->assertDontSee('Chưa có dữ liệu')
            ->assertSee('Gói Premium đang hoạt động');

        User::factory()->coach()->inactive()->create();
        $this->get(route('admin.dashboard'))->assertViewHas('stats.total_coaches', 1);
    }

    public function test_workout_counts_use_the_real_table_and_expire_after_60_seconds(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.dashboard'))->assertOk()->assertViewHas('stats.total_workout_logs', 0);
        $this->assertTrue(Cache::has(AdminDashboardStats::WORKOUT_LOGS_CACHE_KEY));

        $this->seed(WorkoutCatalogSeeder::class);
        $exercise = Exercise::query()->firstOrFail();
        User::factory()->create()->workoutLogs()->createMany([
            ['exercise_id' => $exercise->id, 'log_date' => today(), 'duration_minutes' => 20, 'calories_burned' => 120],
            ['exercise_id' => $exercise->id, 'log_date' => today(), 'duration_minutes' => 15, 'calories_burned' => 90],
        ]);
        $this->travel(59)->seconds();
        $this->get(route('admin.dashboard'))->assertViewHas('stats.total_workout_logs', 0);

        $this->travel(2)->seconds();
        $this->get(route('admin.dashboard'))->assertViewHas('stats.total_workout_logs', 2);
    }

    public function test_second_visit_skips_account_aggregation_and_cache_expires_after_300_seconds(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create();
        DB::enableQueryLog();
        try {
            $this->actingAs($admin)->get(route('admin.dashboard'))->assertViewHas('stats.total_users', 1);
            $this->assertSame(1, $this->accountAggregateQueries());

            DB::flushQueryLog();
            $this->get(route('admin.dashboard'))->assertViewHas('stats.total_users', 1);
            $this->assertSame(0, $this->accountAggregateQueries());

            $this->travel(299)->seconds();
            $this->get(route('admin.dashboard'))->assertViewHas('stats.total_users', 1);
            $this->assertSame(0, $this->accountAggregateQueries());

            $this->travel(2)->seconds();
            $this->get(route('admin.dashboard'))->assertViewHas('stats.total_users', 1);
            $this->assertSame(1, $this->accountAggregateQueries());
        } finally {
            DB::disableQueryLog();
        }
    }

    public function test_registration_deletion_and_role_changes_invalidate_the_cached_counts(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertViewHas('stats.total_users', 0);
        $this->assertTrue(Cache::has(AdminDashboardStats::ACCOUNTS_CACHE_KEY));
        $this->app['auth']->forgetGuards();

        $this->post(route('register.submit'), [
            'name' => 'New Member',
            'email' => 'new-member@gmail.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard'));
        $this->assertFalse(Cache::has(AdminDashboardStats::ACCOUNTS_CACHE_KEY));
        $member = User::whereEmail('new-member@gmail.com')->sole();

        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertViewHas('stats.total_users', 1);
        $this->patch(route('admin.users.toggle-role', $member), ['expected_role' => 'user'])
            ->assertRedirect(route('admin.users.index'));
        $this->assertFalse(Cache::has(AdminDashboardStats::ACCOUNTS_CACHE_KEY));
        $this->get(route('admin.dashboard'))
            ->assertViewHas('stats.total_users', 0)
            ->assertViewHas('stats.total_coaches', 1);

        $member->fresh()->delete();
        $this->assertFalse(Cache::has(AdminDashboardStats::ACCOUNTS_CACHE_KEY));
        $this->get(route('admin.dashboard'))->assertViewHas('stats.total_coaches', 0);
    }

    public function test_locks_and_remember_login_leave_account_counts_cached(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create(['remember_token' => null]);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertViewHas('stats.total_users', 1);

        foreach (['1', '0'] as $expected) {
            $this->patch(route('admin.users.toggle-status', $member), ['expected_active' => $expected])
                ->assertRedirect(route('admin.users.index'))->assertSessionHas('success');

            $this->assertTrue(Cache::has(AdminDashboardStats::ACCOUNTS_CACHE_KEY));
        }

        $this->app['auth']->forgetGuards();
        $this->post(route('login.submit'), ['email' => $member->email, 'password' => 'password', 'remember' => '1'])
            ->assertRedirect(route('dashboard'));

        $this->assertNotNull($member->fresh()->remember_token);
        $this->assertSame(1, (int) Cache::get(AdminDashboardStats::ACCOUNTS_CACHE_KEY)['user']);
    }

    public function test_rolled_back_account_updates_leave_the_cache_intact(): void
    {
        $member = User::factory()->create();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))
            ->assertViewHas('stats.total_users', 1);

        DB::beginTransaction();
        try {
            $member->role = User::ROLE_COACH;
            $member->save();
        } finally {
            DB::rollBack();
        }

        $this->assertSame(User::ROLE_USER, $member->fresh()->role);
        $this->assertTrue(Cache::has(AdminDashboardStats::ACCOUNTS_CACHE_KEY));
    }

    private function accountAggregateQueries(): int
    {
        return collect(DB::getQueryLog())->filter(fn (array $entry) => str_contains(strtolower($entry['query']), 'count(*)') && str_contains(strtolower($entry['query']), 'group by')
        )->count();
    }
}
