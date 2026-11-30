<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('health_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique('user_id');
            $table->decimal('height_cm', 5, 1);
            $table->decimal('current_weight_kg', 5, 1);
            $table->decimal('target_weight_kg', 5, 1);
            $table->date('birth_date');
            $table->enum('gender', ['male', 'female']);
            $table->enum('activity_level', ['sedentary', 'light', 'moderate', 'active', 'very_active'])->default('light');
            $table->enum('goal', ['lose', 'maintain', 'gain'])->default('maintain');
            $table->unsignedInteger('water_goal_ml')->default(2000);
            $table->decimal('bmi', 4, 1)->nullable();
            $table->decimal('bmr', 7, 1)->nullable();
            $table->decimal('tdee', 7, 1)->nullable();
            $table->decimal('target_calories', 7, 1)->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->foreign('user_id', 'fk_hp_user')->references('id')->on('users')->cascadeOnDelete();
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE health_profiles ADD CONSTRAINT chk_hp_positive CHECK (
                height_cm > 0 AND current_weight_kg > 0 AND target_weight_kg > 0 AND water_goal_ml > 0
            )');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('health_profiles');
    }
};
