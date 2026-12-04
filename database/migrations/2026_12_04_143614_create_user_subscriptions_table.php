<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('membership_plan_id')->constrained()->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('amount', 12, 0)->unsigned()->default(0);
            $table->string('transaction_code', 50)->unique();
            $table->enum('status', ['active', 'expired', 'cancelled'])->default('active');
            $table->timestamps();

            $table->index(['user_id', 'status', 'end_date'], 'idx_us_user_status_end');
        });

        $indexSql = match (DB::getDriverName()) {
            'sqlite' => "CREATE UNIQUE INDEX uq_us_one_active_per_user
                         ON user_subscriptions (user_id) WHERE status = 'active'",
            'mariadb' => "ALTER TABLE user_subscriptions
                          ADD active_user_id BIGINT UNSIGNED
                              AS (CASE WHEN status = 'active' THEN user_id END) VIRTUAL,
                          ADD UNIQUE INDEX uq_us_one_active_per_user (active_user_id)",
            default => "CREATE UNIQUE INDEX uq_us_one_active_per_user ON user_subscriptions
                        ((CASE WHEN status = 'active' THEN user_id ELSE NULL END))",
        };

        try {
            DB::statement($indexSql);
        } catch (\Throwable $exception) {
            Schema::drop('user_subscriptions');
            throw $exception;
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_subscriptions');
    }
};
