<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WeightLog;

class WeightLogPolicy
{
    public function update(User $user, WeightLog $weightLog): bool
    {
        return (string) $weightLog->user_id === (string) $user->getKey();
    }

    public function delete(User $user, WeightLog $weightLog): bool
    {
        return $this->update($user, $weightLog);
    }
}
