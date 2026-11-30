<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weight_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->date('log_date');
            $table->decimal('weight_kg', 5, 1);
            $table->string('note')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->unique(['user_id', 'log_date'], 'uq_weight_user_date');
            $table->foreign('user_id', 'fk_wl_user')->references('id')->on('users')->cascadeOnDelete();
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE weight_logs ADD CONSTRAINT chk_wl_weight_positive CHECK (weight_kg > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('weight_logs');
    }
};
