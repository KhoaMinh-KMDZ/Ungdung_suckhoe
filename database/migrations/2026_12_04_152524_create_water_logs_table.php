<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tạo bảng lưu nhật ký uống nước.
     */
    public function up(): void
    {
        Schema::create('water_logs', function (Blueprint $table): void {
            $table->id();

            // Liên kết với người dùng ghi nhận lượng nước.
            $table->unsignedBigInteger('user_id');

            // Ngày ghi nhận uống nước.
            $table->date('log_date');

            // Lượng nước đã uống, tính bằng ml.
            $table->unsignedInteger('amount_ml');

            // Thời gian tạo và cập nhật nhật ký.
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')
                ->nullable()
                ->useCurrent()
                ->useCurrentOnUpdate();

            // Tăng tốc truy vấn nhật ký theo người dùng và ngày.
            $table->index(
                ['user_id', 'log_date'],
                'idx_water_user_date'
            );

            // Khi xóa người dùng, nhật ký uống nước bị xóa theo.
            $table->foreign('user_id', 'fk_water_user')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });

        // Kiểm tra lượng nước phải lớn hơn 0 trên MySQL/MariaDB.
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("
                ALTER TABLE water_logs
                ADD CONSTRAINT chk_water_amount_positive
                CHECK (amount_ml > 0)
            ");
        }
    }

    /**
     * Xóa bảng nhật ký uống nước khi rollback.
     */
    public function down(): void
    {
        Schema::dropIfExists('water_logs');
    }
};