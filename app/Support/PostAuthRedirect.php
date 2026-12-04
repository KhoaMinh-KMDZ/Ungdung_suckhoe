<?php

namespace App\Support;

use App\Http\Middleware\RoleMiddleware;
use App\Models\User;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PostAuthRedirect
{
    public function __construct(private Router $router) {}

    public function defaultUrl(User $user): string
    {
        return route(match ($user->role) {
            User::ROLE_USER => 'dashboard',
            User::ROLE_COACH => 'coach.workout-plans.index',
            User::ROLE_ADMIN => 'admin.dashboard',
            default => 'home',
        });
    }

    public function destination(Request $request, User $user): string
    {
        $url = $request->session()->pull('url.intended');

        if (! is_string($url) || ! $this->matchesOrigin($request, $url)) {
            return $this->defaultUrl($user);
        }

        try {
            $route = $this->router->getRoutes()->match(Request::create($url, 'GET'));
        } catch (NotFoundHttpException|MethodNotAllowedHttpException) {
            return $this->defaultUrl($user);
        }

        if ($route->named('login', 'register', 'logout')) {
            return $this->defaultUrl($user);
        }

        foreach ($this->router->gatherRouteMiddleware($route) as $middleware) {
            [$class, $arguments] = array_pad(explode(':', $middleware, 2), 2, '');

            if ($class === RedirectIfAuthenticated::class ||
                ($class === RoleMiddleware::class && ! RoleMiddleware::allows($user, ...explode(',', $arguments)))) {
                return $this->defaultUrl($user);
            }
        }

        return $url;
    }

    private function matchesOrigin(Request $request, string $url): bool
    {
        if (preg_match('/[\x00-\x20\x7f]/', $url) || str_contains($url, '\\')) {
            return false;
        }

        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');

        return $scheme === $request->getScheme()
            && strcasecmp($parts['host'] ?? '', $request->getHost()) === 0
            && ($parts['port'] ?? ($scheme === 'https' ? 443 : 80)) === $request->getPort()
            && ! isset($parts['user'])
            && ! isset($parts['pass']);
    }
}
