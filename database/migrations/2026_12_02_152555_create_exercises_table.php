<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('muscle_group_id')->constrained('muscle_groups')->restrictOnDelete();
            $table->string('name',150)->unique();
            $table->enum('difficulty',['beginner','intermediate','advanced'])->default('beginner');
            $table->string('equipment',255)->nullable();
            $table->decimal('calories_per_min',5,2)->nullable();
            $table->string('video_url',255)->nullable();
            $table->text('instructions')->nullable();
            $table->string('image',255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            //dòng này giúp cho người dùng có thể tìm kiếm bài tập theo nhóm cơ, độ khó và trạng thái hoạt động một cách nhanh chóng và hiệu quả hơn.
            $table->index(['muscle_group_id', 'difficulty', 'is_active'],'idx_ex_group_difficulty_active');
        });

        //Ràng buộc kiểm tra giá trị calories_per_min phải lớn hơn 0
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE exercises ADD CONSTRAINT chk_ex_calories_positive CHECK (calories_per_min > 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exercises');
    }
};
