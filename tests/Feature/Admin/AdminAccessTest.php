<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_routes_match_blade_and_require_the_admin_role(): void
    {
        $expected = [
            'admin.dashboard' => ['admin', ['GET', 'HEAD']],
            'admin.users.index' => ['admin/users', ['GET', 'HEAD']],
            'admin.users.toggle-status' => ['admin/users/{user}/toggle-status', ['PATCH']],
            'admin.users.toggle-role' => ['admin/users/{user}/toggle-role', ['PATCH']],
        ];

        foreach ($expected as $name => [$uri, $methods]) {
            $route = Route::getRoutes()->getByName($name);
            $this->assertNotNull($route, $name);
            $this->assertSame($uri, $route->uri());
            $this->assertSame($methods, $route->methods());
            $this->assertContains('auth', $route->gatherMiddleware());
            $this->assertContains('role:admin', $route->gatherMiddleware());
        }
    }

    public function test_all_admin_routes_redirect_guests_to_login(): void
    {
        $target = User::factory()->create();

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
        $this->patch(route('admin.users.toggle-status', $target))->assertRedirect(route('login'));
        $this->patch(route('admin.users.toggle-role', $target))->assertRedirect(route('login'));
    }

    #[DataProvider('nonAdminRoles')]
    public function test_other_roles_get_403_and_cannot_change_the_target(string $role): void
    {
        $actor = User::factory()->create(['role' => $role]);
        $target = User::factory()->create();
        $snapshot = $target->fresh()->getAttributes();

        $this->actingAs($actor)->get(route('admin.dashboard'))->assertForbidden()
            ->assertSee('Bạn không có quyền truy cập trang này');
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->patch(route('admin.users.toggle-status', $target))->assertForbidden();
        $this->patch(route('admin.users.toggle-role', $target))->assertForbidden();
        $this->get(route('home'))->assertDontSee('Trang quản trị');

        $this->assertSame($snapshot, $target->fresh()->getAttributes());
    }

    public static function nonAdminRoles(): array
    {
        return [['user'], ['coach']];
    }

    public function test_admin_can_open_read_pages_but_cannot_use_get_for_toggles(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.users.index'))->assertOk();
        $this->get(route('admin.users.toggle-status', $target))->assertMethodNotAllowed();
        $this->get(route('admin.users.toggle-role', $target))->assertMethodNotAllowed();
        $this->get(route('home'))->assertSee('Trang quản trị')->assertSee(route('admin.dashboard'));
    }
}
