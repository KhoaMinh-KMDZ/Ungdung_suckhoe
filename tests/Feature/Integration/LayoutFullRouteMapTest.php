<?php

namespace Tests\Feature\Integration;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class LayoutFullRouteMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_layouts_and_errors_render_with_all_module_links_available(): void
    {
        $this->registerMissingModuleRoutes();

        $member = User::factory()->create();
        $coach = User::factory()->coach()->create();
        $admin = User::factory()->admin()->create();

        foreach ([$member, $coach, $admin] as $user) {
            $this->app['auth']->forgetGuards();
            $this->actingAs($user)->get(route('password.change'))->assertOk()
                ->assertSee('Cập nhật mật khẩu');
        }

        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Sắp có');
        $this->get(route('admin.users.index'))->assertOk()->assertDontSee('Sắp có');

        $this->app['auth']->forgetGuards();
        $this->actingAs($member)->get(route('admin.dashboard'))->assertForbidden()
            ->assertSee('Bạn không có quyền truy cập trang này');
        $this->get('/__test/integration/nonexistent-page')->assertNotFound()
            ->assertSee('Không tìm thấy trang');
    }

    private function registerMissingModuleRoutes(): void
    {
        foreach (RouteContractTest::MODULE_GET_ROUTES as $name) {
            if (Route::has($name)) {
                continue;
            }

            $middleware = ['web'];

            if (! in_array($name, RouteContractTest::PUBLIC_MODULE_ROUTES, true)) {
                $middleware[] = 'auth';
            }

            if (Str::startsWith($name, 'admin.')) {
                $middleware[] = 'role:admin';
            } elseif (Str::startsWith($name, 'coach.')) {
                $middleware[] = 'role:coach';
            }

            Route::get('/__test/integration/modules/'.str_replace('.', '/', $name), fn () => 'module test')
                ->middleware($middleware)
                ->name($name);
        }

        Route::getRoutes()->refreshNameLookups();
    }
}
