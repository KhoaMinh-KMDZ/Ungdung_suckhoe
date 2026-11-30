<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['admin' => 'admin', 'coach' => 'coach', 'staff' => 'coach,admin'] as $path => $roles) {
            Route::middleware(['web', 'auth', 'role:'.$roles])
                ->get('/__test/auth/'.$path, fn () => 'role granted');
        }
    }

    public function test_guests_going_to_role_routes_are_redirected_to_login(): void
    {
        $this->get('/__test/auth/admin')->assertRedirect(route('login'));
        $this->get('/__test/auth/coach')->assertRedirect(route('login'));
    }

    #[DataProvider('roleMatrix')]
    public function test_role_guard_only_allows_listed_roles(string $role, string $area, int $status): void
    {
        $response = $this->actingAs(User::factory()->create(['role' => $role]))
            ->get('/__test/auth/'.$area)
            ->assertStatus($status);

        $response->assertSee($status === 403 ? 'Bạn không có quyền truy cập trang này' : 'role granted');
    }

    public static function roleMatrix(): array
    {
        return [
            ['user', 'admin', 403],
            ['user', 'coach', 403],
            ['user', 'staff', 403],
            ['coach', 'admin', 403],
            ['coach', 'coach', 200],
            ['admin', 'coach', 403],
            ['coach', 'staff', 200],
            ['admin', 'staff', 200],
            ['admin', 'admin', 200],
        ];
    }
}
