<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class DemoSeeder extends Seeder
{
    final public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Seed dữ liệu demo chỉ được chạy ở local hoặc testing.');
        }

        if (strcasecmp(DB::connection()->getDatabaseName(), 'health_fitness_db') === 0) {
            throw new RuntimeException('Database health_fitness_db dùng dữ liệu từ file SQL demo.');
        }

        DB::transaction(fn () => $this->seedDemo());
    }

    abstract protected function seedDemo(): void;

    protected function demoUser(int $id, string $email): User
    {
        return User::query()->whereKey($id)->where('email', $email)->first()
            ?? throw new RuntimeException("Thiếu tài khoản demo {$email} ở ID {$id}. Hãy chạy UserSeeder trước.");
    }
}
