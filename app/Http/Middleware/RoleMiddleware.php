<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            throw new AuthenticationException;
        }

        abort_unless(self::allows($user, ...$roles), 403);

        return $next($request);
    }

    public static function allows(User $user, string ...$roles): bool
    {
        return in_array($user->role, $roles, true);
    }
}
