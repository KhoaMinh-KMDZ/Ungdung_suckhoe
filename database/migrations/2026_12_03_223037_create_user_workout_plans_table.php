<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_workout_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workout_plan_id')->constrained()->restrictOnDelete();
            $table->date('started_at');
            $table->enum('status', ['active', 'completed', 'cancelled'])->default('active');
            $table->timestamps();

            $table->unique(['user_id', 'workout_plan_id'], 'uq_uwp');
            $table->unique(['id', 'workout_plan_id'], 'uq_uwp_id_plan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_workout_plans');
    }
};