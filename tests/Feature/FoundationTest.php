<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_renders_the_existing_fittrack_landing_page(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertViewIs('welcome')
            ->assertSee('FitTrack')
            ->assertSee('id="ftBmiForm"', escape: false);
    }

    public function test_missing_route_renders_the_fittrack_not_found_page(): void
    {
        $this->get('/__test/missing')
            ->assertNotFound()
            ->assertSee('Lỗi 404');
    }

    public function test_forbidden_response_renders_the_fittrack_error_page(): void
    {
        Route::get('/__test/forbidden', fn () => abort(403))->middleware('web');

        $this->get('/__test/forbidden')
            ->assertForbidden()
            ->assertSee('Lỗi 403');
    }

    public function test_the_foundation_tables_have_the_required_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('users', [
            'id', 'name', 'email', 'email_verified_at', 'password', 'role',
            'is_active', 'avatar', 'remember_token', 'created_at', 'updated_at',
        ]));
        $this->assertTrue(Schema::hasColumns('sessions', [
            'id', 'user_id', 'ip_address', 'user_agent', 'payload', 'last_activity',
        ]));
        $this->assertTrue(Schema::hasColumns('cache', ['key', 'value', 'expiration']));
        $this->assertTrue(Schema::hasColumns('cache_locks', ['key', 'owner', 'expiration']));
    }

    public function test_user_factory_supports_each_role_and_the_inactive_state(): void
    {
        $user = User::factory()->create()->refresh();
        $admin = User::factory()->admin()->create()->refresh();
        $coach = User::factory()->coach()->inactive()->create()->refresh();

        $this->assertSame(User::ROLE_USER, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertSame(User::ROLE_ADMIN, $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertSame(User::ROLE_COACH, $coach->role);
        $this->assertFalse($coach->is_active);
    }
}
