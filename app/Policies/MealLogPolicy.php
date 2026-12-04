<?php

namespace App\Policies;

use App\Models\MealLog;
use App\Models\User;

class MealLogPolicy
{
    /**
     * Cho phép người dùng xem danh sách nhật ký của mình.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Chỉ cho phép chủ sở hữu xem nhật ký.
     */
    public function view(User $user, MealLog $mealLog): bool
    {
        return $user->id === $mealLog->user_id;
    }

    /**
     * Cho phép người dùng tạo nhật ký ăn uống.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Chỉ cho phép chủ sở hữu chỉnh sửa nhật ký.
     */
    public function update(User $user, MealLog $mealLog): bool
    {
        return $user->id === $mealLog->user_id;
    }

    /**
     * Chỉ cho phép chủ sở hữu xóa nhật ký.
     */
    public function delete(User $user, MealLog $mealLog): bool
    {
        return $user->id === $mealLog->user_id;
    }

    /**
     * Không sử dụng chức năng khôi phục nhật ký.
     */
    public function restore(User $user, MealLog $mealLog): bool
    {
        return false;
    }

    /**
     * Không cho phép xóa nhật ký vĩnh viễn.
     */
    public function forceDelete(User $user, MealLog $mealLog): bool
    {
        return false;
    }
}