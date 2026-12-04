<?php

namespace Tests\Feature\Admin;

use App\Models\MembershipPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminPremiumStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_displays_a_zero_premium_count(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stats.active_premium', 0)
            ->assertSee('Gói Premium đang hoạt động')
            ->assertSee('0');
    }

    public function test_premium_count_matches_current_access_and_updates_at_local_midnight(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 23:59:59', 'Asia/Ho_Chi_Minh'));
        $admin = User::factory()->admin()->create();
        $coach = User::factory()->coach()->create();
        $plan = $coach->coachedWorkoutPlans()->create([
            'name' => 'Giáo án Premium kiểm thử',
            'level' => 'beginner',
            'duration_weeks' => 1,
            'is_active' => true,
            'is_premium' => true,
        ]);
        $package = MembershipPlan::create([
            'name' => 'Gói Premium kiểm thử',
            'price' => 99000,
            'duration_days' => 30,
            'is_active' => true,
        ]);
        $variants = [
            'valid' => ['2026-11-30', '2026-12-02', 'active', 99000, true],
            'starts today' => ['2026-12-01', '2026-12-02', 'active', 99000, true],
            'ends today' => ['2026-11-30', '2026-12-01', 'active', 99000, true],
            'ends yesterday' => ['2026-11-29', '2026-11-30', 'active', 99000, false],
            'starts tomorrow' => ['2026-12-02', '2026-12-05', 'active', 99000, false],
            'cancelled' => ['2026-11-30', '2026-12-05', 'cancelled', 99000, false],
            'expired status' => ['2026-11-30', '2026-12-05', 'expired', 99000, false],
            'free' => ['2026-11-30', '2026-12-05', 'active', 0, false],
        ];

        $allowed = 0;
        foreach ($variants as $label => [$start, $end, $status, $amount, $expect]) {
            $user = User::factory()->create();
            $this->addSubscription($user, $package, $start, $end, $status, $amount);

            if ($label === 'valid') {
                $this->addSubscription($user, $package, '2026-11-01', '2026-11-29', 'expired', 99000);
            }

            $this->app['auth']->forgetGuards();
            $response = $this->actingAs($user)->get(route('workout.plans.show', $plan));
            $response->assertStatus($expect ? 200 : 403);
            $allowed += (int) ($response->status() === 200);
        }

        $locked = User::factory()->inactive()->create();
        $this->addSubscription($locked, $package, '2026-11-30', '2026-12-01', 'active', 99000);

        $this->app['auth']->forgetGuards();
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()->assertViewHas('stats.active_premium', $allowed + 1);

        $this->travel(1)->seconds();
        // Hai gói kết thúc hôm qua rơi khỏi số đếm, một gói bắt đầu hôm nay được tính.
        $this->get(route('admin.dashboard'))
            ->assertOk()->assertViewHas('stats.active_premium', $allowed);
    }

    private function addSubscription(User $user, MembershipPlan $plan, string $start, string $end, string $status, int $amount): void
    {
        $user->subscriptions()->create([
            'membership_plan_id' => $plan->id,
            'start_date' => $start,
            'end_date' => $end,
            'status' => $status,
            'amount' => $amount,
            'transaction_code' => (string) Str::uuid(),
        ]);
    }
}
