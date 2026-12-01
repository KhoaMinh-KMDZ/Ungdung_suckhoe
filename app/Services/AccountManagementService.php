<?php

namespace App\Services;

use App\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class AccountManagementService
{
    public function __construct(private AccountSessionRevoker $sessions) {}

    public function canManage(User $admin, User $target): bool
    {
        return $admin->role === User::ROLE_ADMIN
            && ! $admin->is($target)
            && in_array($target->role, [User::ROLE_USER, User::ROLE_COACH], true);
    }

    public function toggleStatus(User $admin, User $target, ?bool $expected): bool
    {
        return $this->toggle($admin, $target, 'is_active', $expected, fn (bool $current) => ! $current);
    }

    public function toggleRole(User $admin, User $target, ?string $expected): bool
    {
        return $this->toggle(
            $admin, $target, 'role', $expected,
            fn (string $current) => $current === User::ROLE_USER ? User::ROLE_COACH : User::ROLE_USER,
        );
    }

    private function toggle(User $admin, User $target, string $field, bool|string|null $expected, Closure $opposite): bool
    {
        return DB::transaction(function () use ($admin, $target, $field, $expected, $opposite): bool {
            $account = User::query()->lockForUpdate()->findOrFail($target->getKey());

            if (! $this->canManage($admin, $account)) {
                throw new AuthorizationException;
            }

            $current = $account->getAttribute($field);

            if ($expected !== null && $current !== $expected) {
                return false;
            }

            $account->setAttribute($field, $opposite($current));
            if ($field === 'is_active' && ! $account->is_active) {
                $this->sessions->revoke($account);
            } else {
                $account->save();
            }

            return true;
        }, 3);
    }
}
