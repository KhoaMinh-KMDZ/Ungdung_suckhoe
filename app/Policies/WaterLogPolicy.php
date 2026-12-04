<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WaterLog;

class WaterLogPolicy
{
    /**
     * Cho phép người dùng xem danh sách nhật ký của chính mình.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Chỉ chủ sở hữu được xem nhật ký.
     */
    public function view(User $user, WaterLog $waterLog): bool
    {
        return $user->id === $waterLog->user_id;
    }

    /**
     * Người dùng đã đăng nhập được tạo nhật ký.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Chỉ chủ sở hữu được chỉnh sửa nhật ký.
     */
    public function update(User $user, WaterLog $waterLog): bool
    {
        return $user->id === $waterLog->user_id;
    }

    /**
     * Chỉ chủ sở hữu được xóa nhật ký.
     */
    public function delete(User $user, WaterLog $waterLog): bool
    {
        return $user->id === $waterLog->user_id;
    }
}
