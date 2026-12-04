<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tạo bảng lưu nhật ký ăn uống.
     */
    public function up(): void
    {
        Schema::create('meal_logs', function (Blueprint $table): void {
            $table->id();

            // Liên kết với người dùng ghi nhật ký.
            $table->unsignedBigInteger('user_id');

            // Liên kết với thực phẩm được chọn.
            $table->unsignedBigInteger('food_id');

            // Ngày ghi nhận bữa ăn.
            $table->date('log_date');

            // Loại bữa ăn: sáng, trưa, tối hoặc bữa phụ.
            $table->enum('meal_type', [
                'breakfast',
                'lunch',
                'dinner',
                'snack',
            ]);

            // Khối lượng thực phẩm, tính theo g hoặc ml.
            $table->decimal('quantity_g', 7, 1);

            // Lưu đơn vị tính tại thời điểm ghi nhận.
            $table->enum('unit_at_log', ['100g', '100ml']);

            // Lưu cố định các giá trị dinh dưỡng tại thời điểm ăn.
            $table->decimal('calories', 8, 2)->default(0);
            $table->decimal('protein', 7, 2)->default(0);
            $table->decimal('carb', 7, 2)->default(0);
            $table->decimal('fat', 7, 2)->default(0);

            // Thời gian tạo và cập nhật nhật ký.
            $table->timestamps();

            // Tăng tốc truy vấn nhật ký theo người dùng và ngày.
            $table->index(
                ['user_id', 'log_date'],
                'idx_meal_user_date'
            );

            // Người dùng bị xóa thì nhật ký của người đó bị xóa theo.
            $table->foreign('user_id', 'fk_meal_user')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            // Không cho phép xóa thực phẩm đã được ghi trong nhật ký.
            $table->foreign('food_id', 'fk_meal_food')
                ->references('id')
                ->on('foods')
                ->onDelete('restrict');
        });

        // Kiểm tra giá trị hợp lệ trên MySQL.
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE meal_logs
                ADD CONSTRAINT chk_meal_values
                CHECK (
                    quantity_g > 0
                    AND calories >= 0
                    AND protein >= 0
                    AND carb >= 0
                    AND fat >= 0
                )
            ");
        }
    }

    /**
     * Xóa bảng nhật ký ăn uống khi rollback migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('meal_logs');
    }
};