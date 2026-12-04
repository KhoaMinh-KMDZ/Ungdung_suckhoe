<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE VIEW user_workout_plan_progress AS
            SELECT u.id AS user_workout_plan_id, u.user_id, u.workout_plan_id,
                   COALESCE(d.total_days, 0) AS total_days,
                   COALESCE(c.completed_days, 0) AS completed_days,
                   COALESCE(
                       ROUND(100.0 * c.completed_days / NULLIF(d.total_days, 0)),
                       0
                   ) AS progress_percent
            FROM user_workout_plans u
            LEFT JOIN (
                SELECT workout_plan_id, COUNT(*) AS total_days
                FROM workout_plan_days
                GROUP BY workout_plan_id
            ) d ON d.workout_plan_id = u.workout_plan_id
            LEFT JOIN (
                SELECT user_workout_plan_id, COUNT(*) AS completed_days
                FROM user_plan_day_completions
                GROUP BY user_workout_plan_id
            ) c ON c.user_workout_plan_id = u.id
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS user_workout_plan_progress');
    }
};
