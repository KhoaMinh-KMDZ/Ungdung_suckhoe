<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workout_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained('exercises')->restrictOnDelete();
            $table->date('log_date');
            $table->unsignedInteger('duration_minutes');
            $table->unsignedInteger('sets')->nullable();
            $table->unsignedInteger('reps')->nullable();
            $table->decimal('calories_burned', 8, 2)->default(0);
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'log_date'], 'idx_wlog_user_date');
        });

        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE workout_logs ADD CONSTRAINT chk_wlog_values CHECK (duration_minutes > 0 AND calories_burned >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('workout_logs');
    }
};