<?php

namespace Database\Seeders;

use App\Models\User;
use RuntimeException;

class UserSeeder extends DemoSeeder
{
    private const ACCOUNTS = [
        1 => ['Quản Trị Viên', 'admin@healthapp.test', User::ROLE_ADMIN, true],
        2 => ['HLV Nguyễn Hoàng', 'coach1@healthapp.test', User::ROLE_COACH, true],
        3 => ['HLV Trần Lan', 'coach2@healthapp.test', User::ROLE_COACH, true],
        4 => ['Lê Văn An', 'an@healthapp.test', User::ROLE_USER, true],
        5 => ['Phạm Thị Bình', 'binh@healthapp.test', User::ROLE_USER, true],
        6 => ['Võ Minh Chi', 'chi@healthapp.test', User::ROLE_USER, false],
    ];

    protected function seedDemo(): void
    {
        foreach (self::ACCOUNTS as $id => [$name, $email, $role, $active]) {
            $account = User::query()->whereKey($id)->orWhere('email', $email)->lockForUpdate()->first();

            if ($account && ((int) $account->id !== $id || $account->email !== $email)) {
                throw new RuntimeException("ID {$id} hoặc email {$email} đã thuộc về tài khoản khác.");
            }

            $account ??= new User;
            $account->id = $id;
            $account->name = $name;
            $account->email = $email;
            $account->password = 'password';
            $account->role = $role;
            $account->is_active = $active;
            $account->save();
        }
    }
}
