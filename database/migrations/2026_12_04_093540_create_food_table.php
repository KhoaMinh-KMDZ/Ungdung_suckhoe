<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('foods', function (Blueprint $table): void {
            $table->id();

            $table->string('name', 150);
            $table->string('category', 50);

            $table->enum('unit', ['100g', '100ml'])
                ->default('100g');

            $table->decimal('calories', 7, 2);
            $table->decimal('protein', 6, 2)->default(0);
            $table->decimal('carb', 6, 2)->default(0);
            $table->decimal('fat', 6, 2)->default(0);

            $table->string('image', 255)->nullable();
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique('name', 'uq_food_name');

            $table->index(
                ['category', 'is_active'],
                'idx_food_category_active'
            );
        });

        // Chỉ thêm CHECK constraint trên MySQL.
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE foods ADD CONSTRAINT chk_food_nonneg
                 CHECK (
                     calories >= 0
                     AND protein >= 0
                     AND carb >= 0
                     AND fat >= 0
                 )'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('foods');
    }
};
