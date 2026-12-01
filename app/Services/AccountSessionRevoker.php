<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountSessionRevoker
{
    /**
     * Lưu thay đổi của tài khoản đã khóa dòng và thu hồi phiên trong cùng giao dịch.
     */
    public function revoke(User $account, ?string $keepSessionId = null): void
    {
        if ($account->getRememberToken() !== null) {
            $account->setRememberToken(Str::random(60));
        }

        $account->save();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table'))
                ->where('user_id', $account->getAuthIdentifier())
                ->when($keepSessionId !== null, fn ($sessions) => $sessions->where('id', '!=', $keepSessionId))
                ->delete();
        }
    }
}
