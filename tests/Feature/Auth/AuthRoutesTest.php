<?php

namespace Tests\Feature\Auth;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthRoutesTest extends TestCase
{
    public function test_auth_route_names_methods_uris_and_middleware_match_the_blade_contract(): void
    {
        $routes = [
            'login' => ['login', ['GET', 'HEAD'], 'guest'],
            'login.submit' => ['login', ['POST'], 'guest'],
            'register' => ['register', ['GET', 'HEAD'], 'guest'],
            'register.submit' => ['register', ['POST'], 'guest'],
            'logout' => ['logout', ['POST'], 'auth'],
            'password.change' => ['password/change', ['GET', 'HEAD'], 'auth'],
            'password.change.update' => ['password/change', ['PUT'], 'auth'],
        ];

        foreach ($routes as $name => [$uri, $methods, $middleware]) {
            $route = Route::getRoutes()->getByName($name);

            $this->assertNotNull($route, $name);
            $this->assertSame($uri, $route->uri());
            $this->assertSame($methods, $route->methods());
            $this->assertContains($middleware, $route->gatherMiddleware());
        }
    }
}
