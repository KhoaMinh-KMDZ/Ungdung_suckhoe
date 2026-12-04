<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserSubscription;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminDashboardStats
{
    public const ACCOUNTS_CACHE_KEY = 'admin.stats.accounts';

    public const WORKOUT_LOGS_CACHE_KEY = 'admin.stats.workout_logs';

    /** @return array{total_users: int, total_coaches: int, total_workout_logs: int|null, active_premium: int} */
    public function get(): array
    {
        $accounts = Cache::remember(self::ACCOUNTS_CACHE_KEY, 300, fn () => User::query()
            ->selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role')
            ->all());

        // TODO: Dùng model nhật ký tập của Toàn sau khi ghép module.
        $workoutLogs = Schema::hasTable('workout_logs')
            ? Cache::remember(self::WORKOUT_LOGS_CACHE_KEY, 60, fn () => DB::table('workout_logs')->count())
            : null;

        return [
            'total_users' => (int) ($accounts[User::ROLE_USER] ?? 0),
            'total_coaches' => (int) ($accounts[User::ROLE_COACH] ?? 0),
            'total_workout_logs' => $workoutLogs,
            // Gói được kích hoạt ở module hội viên và có thể đổi hiệu lực khi sang ngày.
            'active_premium' => UserSubscription::query()->currentPremium()->distinct()->count('user_id'),
        ];
    }
}
