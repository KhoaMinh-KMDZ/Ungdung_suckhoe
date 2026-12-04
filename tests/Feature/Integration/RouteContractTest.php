<?php

namespace Tests\Feature\Integration;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class RouteContractTest extends TestCase
{
    use RefreshDatabase;

    private const KHOA_ROUTES = [
        'home' => 'GET',
        'login' => 'GET',
        'login.submit' => 'POST',
        'register' => 'GET',
        'register.submit' => 'POST',
        'logout' => 'POST',
        'password.change' => 'GET',
        'password.change.update' => 'PUT',
        'health.profile.edit' => 'GET',
        'health.profile.update' => 'PUT',
        'health.weights.index' => 'GET',
        'health.weights.store' => 'POST',
        'health.weights.destroy' => 'DELETE',
        'admin.dashboard' => 'GET',
        'admin.users.index' => 'GET',
        'admin.users.toggle-status' => 'PATCH',
        'admin.users.toggle-role' => 'PATCH',
    ];

    public const MODULE_GET_ROUTES = [
        'workout.exercises.index', 'workout.logs.index', 'workout.plans.index',
        'admin.muscle-groups.index', 'admin.exercises.index', 'coach.workout-plans.index',
        'coach.workout-plans.create', 'membership.index', 'admin.membership-plans.index',
        'dashboard', 'nutrition.meal-logs.index', 'nutrition.water-logs.index', 'admin.foods.index',
        'articles.index', 'admin.articles.index', 'coach.articles.index',
    ];

    public const PUBLIC_MODULE_ROUTES = ['workout.exercises.index', 'workout.exercises.show', 'articles.index', 'articles.show'];

    public function test_all_khoa_routes_exist_and_module_routes_use_the_expected_methods_when_present(): void
    {
        $routes = Route::getRoutes();

        foreach (self::KHOA_ROUTES as $name => $method) {
            $route = $routes->getByName($name);
            $this->assertNotNull($route, "Thiếu route {$name} trong routes/web.php.");
            $this->assertMethods($route, $method);
        }

        foreach (self::MODULE_GET_ROUTES as $name) {
            $route = $routes->getByName($name);

            if ($route !== null) {
                $this->assertMethods($route, 'GET');
            }
        }
    }

    public function test_every_registered_route_follows_the_group_auth_and_mutation_contract(): void
    {
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName() ?? '';
            $uri = trim($route->uri(), '/');
            $routeLabel = $name !== '' ? "{$name} ({$route->uri()})" : $route->uri();
            $middleware = $route->gatherMiddleware();
            $hasAuth = collect($middleware)->contains(fn ($entry) => $entry === 'auth' || Str::startsWith($entry, 'auth:'));

            if ($uri !== 'up') {
                $this->assertContains('web', $middleware, "{$routeLabel} cần nằm trong nhóm web.");
            }

            foreach (['admin', 'coach'] as $role) {
                if (Str::startsWith($name, $role.'.') || $uri === $role || Str::startsWith($uri, $role.'/')) {
                    $roles = collect($middleware)->filter(fn ($entry) => Str::startsWith($entry, 'role:'))
                        ->flatMap(fn ($entry) => explode(',', Str::after($entry, 'role:')));

                    $this->assertTrue($hasAuth, "{$routeLabel} cần middleware auth.");
                    $this->assertTrue($roles->containsStrict($role), "{$routeLabel} cần middleware role chứa {$role}.");
                }
            }

            if (in_array($name, self::PUBLIC_MODULE_ROUTES, true)) {
                $this->assertFalse($hasAuth, "{$routeLabel} cần mở cho khách.");
                $this->assertNotContains('guest', $middleware, "{$routeLabel} cũng cần mở cho tài khoản đã đăng nhập.");
            } elseif ($name !== '' && $name !== 'home' && ! Str::startsWith($name, ['login', 'register'])) {
                $this->assertTrue($hasAuth, "{$routeLabel} cần middleware auth.");
            }

            if (preg_match('/\.(store|update|destroy|toggle-[^.]+)$/', $name)) {
                $this->assertNotContains('GET', $route->methods(), "{$routeLabel} thay đổi dữ liệu, hãy dùng POST, PUT, PATCH hoặc DELETE.");
            }
        }
    }

    private function assertMethods(RegisteredRoute $route, string $method): void
    {
        $methods = array_values(array_diff($route->methods(), ['HEAD']));
        $this->assertSame([$method], $methods, "Route {$route->getName()} cần dùng {$method}.");
    }
}
