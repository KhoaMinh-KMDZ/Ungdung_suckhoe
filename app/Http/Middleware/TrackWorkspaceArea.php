<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackWorkspaceArea
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->role === User::ROLE_COACH && $request->hasSession()) {
            if ($request->is('coach', 'coach/*')) {
                $request->session()->put('workspace_area', 'coach');
            } elseif ($request->is(
                'dashboard',
                'health/weights',
                'health/weights/*',
                'workout/logs',
                'workout/logs/*',
                'workout/plans',
                'workout/plans/*',
                'nutrition/*',
                'articles',
                'articles/*',
                'membership',
                'membership/*'
            )) {
                $request->session()->put('workspace_area', 'user');
            }
        }

        return $next($request);
    }
}
