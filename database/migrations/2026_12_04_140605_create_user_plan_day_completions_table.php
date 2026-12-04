<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_plan_day_completions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_workout_plan_id');
            $table->unsignedBigInteger('workout_plan_id');
            $table->unsignedTinyInteger('day_number');
            $table->timestamp('completed_at')->nullable()->useCurrent();
            $table->timestamps();

            $table->unique(['user_workout_plan_id', 'day_number'], 'uq_upd');

            $table->foreign(['user_workout_plan_id', 'workout_plan_id'], 'fk_upd_uwp')
                ->references(['id', 'workout_plan_id'])
                ->on('user_workout_plans')
                ->cascadeOnDelete();

            $table->foreign(['workout_plan_id', 'day_number'], 'fk_upd_day')
                ->references(['workout_plan_id', 'day_number'])
                ->on('workout_plan_days')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_plan_day_completions');
    }
};