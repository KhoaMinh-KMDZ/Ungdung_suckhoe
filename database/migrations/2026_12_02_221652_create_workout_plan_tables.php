<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workout_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coach_id')->constrained('users')->restrictOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->enum('level', ['beginner', 'intermediate', 'advanced'])->default('beginner');
            $table->unsignedTinyInteger('duration_weeks')->default(4);
            $table->string('cover_image', 255)->nullable();
            $table->boolean('is_premium')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('workout_plan_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_plan_id')->constrained('workout_plans')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_number');
            $table->timestamps();

            $table->unique(['workout_plan_id', 'day_number'], 'uq_wpd_plan_day');
        });

        Schema::create('workout_plan_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workout_plan_id');
            $table->unsignedTinyInteger('day_number');
            $table->foreignId('exercise_id')->constrained('exercises')->restrictOnDelete();
            $table->unsignedInteger('sets')->nullable();
            $table->unsignedInteger('reps')->nullable();
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->unsignedTinyInteger('sort_order')->default(1);
            $table->timestamps();

            $table->index(['workout_plan_id', 'day_number', 'sort_order'], 'idx_wpi_plan_day_order');
            $table->foreign(['workout_plan_id', 'day_number'], 'fk_wpi_day')->references(['workout_plan_id', 'day_number'])->on('workout_plan_days')->cascadeOnDelete();
        });

        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE workout_plans ADD CONSTRAINT chk_wp_duration_positive CHECK (duration_weeks > 0)');
            DB::statement('ALTER TABLE workout_plan_days ADD CONSTRAINT chk_wpd_day_positive CHECK (day_number > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('workout_plan_items');
        Schema::dropIfExists('workout_plan_days');
        Schema::dropIfExists('workout_plans');
    }
};