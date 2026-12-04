<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! $this->usesMySqlDdl()) {
            return;
        }

        // Các trường này đã được Form Request kiểm tra. Kiểm tra thêm dữ liệu
        // cũ nhập ngoài ứng dụng trước khi thu hẹp kiểu cột.
        if (
            DB::table('muscle_groups')->whereNotIn('is_active', ['0', '1'])->exists()
                || DB::table('exercises')->whereNull('calories_per_min')->orWhereRaw('CHAR_LENGTH(equipment) > 100')->exists()
                || DB::table('user_subscriptions')->whereColumn('end_date', '<', 'start_date')->exists()
        ) {
            throw new RuntimeException('Dữ liệu cũ chưa hợp lệ: kiểm tra trạng thái nhóm cơ, calo/phút và thiết bị của bài tập, hoặc ngày kết thúc gói.');
        }

        Schema::table('muscle_groups', function (Blueprint $table): void {
            $table->boolean('is_active')->default(true)->change();
        });

        Schema::table('exercises', function (Blueprint $table): void {
            $table->string('equipment', 100)->nullable()->change();
            $table->decimal('calories_per_min', 5, 2)->change();
        });

        Schema::table('membership_plans', function (Blueprint $table): void {
            $table->decimal('price', 12, 0)->default(0)->change();
        });

        if (! $this->hasCheck('membership_plans', 'chk_mp_price_nonneg')) {
            DB::statement('ALTER TABLE membership_plans ADD CONSTRAINT chk_mp_price_nonneg CHECK (price >= 0)');
        }

        Schema::table('user_subscriptions', function (Blueprint $table): void {
            $table->decimal('amount', 12, 0)->default(0)->change();
        });

        if (! $this->hasCheck('user_subscriptions', 'chk_us_dates_and_amount')) {
            DB::statement('ALTER TABLE user_subscriptions ADD CONSTRAINT chk_us_dates_and_amount CHECK (end_date >= start_date AND amount >= 0)');
        }
    }

    public function down(): void
    {
        if (! $this->usesMySqlDdl()) {
            return;
        }

        $drop = DB::getDriverName() === 'mariadb' ? 'DROP CONSTRAINT' : 'DROP CHECK';
        DB::statement("ALTER TABLE user_subscriptions {$drop} chk_us_dates_and_amount");
        DB::statement("ALTER TABLE membership_plans {$drop} chk_mp_price_nonneg");

        Schema::table('user_subscriptions', function (Blueprint $table): void {
            $table->decimal('amount', 12, 0)->unsigned()->default(0)->change();
        });

        Schema::table('membership_plans', function (Blueprint $table): void {
            $table->decimal('price', 12, 0)->unsigned()->default(0)->change();
        });

        Schema::table('exercises', function (Blueprint $table): void {
            $table->string('equipment', 255)->nullable()->change();
            $table->decimal('calories_per_min', 5, 2)->nullable()->change();
        });

        Schema::table('muscle_groups', function (Blueprint $table): void {
            $table->string('is_active')->default(true)->change();
        });
    }

    private function usesMySqlDdl(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }

    private function hasCheck(string $table, string $name): bool
    {
        return DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', DB::connection()->getDatabaseName())
            ->where('TABLE_NAME', $table)
            ->where('CONSTRAINT_TYPE', 'CHECK')
            ->where('CONSTRAINT_NAME', $name)
            ->exists();
    }
};
