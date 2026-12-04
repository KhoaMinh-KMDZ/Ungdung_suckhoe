<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AdminAccountActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_toggles_preserve_other_fields_and_filter_context(): void
    {
        $admin = User::factory()->admin()->create();
        $query = ['q' => 'member', 'role' => 'user', 'status' => 'active', 'page' => 2];
        $destination = route('admin.users.index', $query);

        foreach ([User::factory()->create(), User::factory()->coach()->create()] as $target) {
            $before = $target->fresh();
            $action = route('admin.users.toggle-status', ['user' => $target->id, ...$query]);
            $this->actingAs($admin)->patch($action, [
                'expected_active' => '1', 'is_active' => false, 'role' => 'admin', 'name' => 'Changed',
            ])->assertRedirect($destination)->assertSessionHas('success');

            $target->refresh();
            $this->assertFalse($target->is_active);
            $this->assertSame($before->only(['role', 'name', 'email', 'password']),
                $target->only(['role', 'name', 'email', 'password']));
            $this->assertNotSame($before->remember_token, $target->remember_token);

            $this->patch($action, ['is_active' => false])
                ->assertRedirect($destination)->assertSessionHas('success');
            $this->assertTrue($target->fresh()->is_active);
            $this->assertSame($target->remember_token, $target->fresh()->remember_token);
        }
    }

    public function test_admin_targets_are_forbidden_and_unknown_targets_are_not_found(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();
        $this->actingAs($admin);

        foreach (['admin.users.toggle-status', 'admin.users.toggle-role'] as $route) {
            foreach ([$admin, $other] as $target) {
                $snapshot = $target->fresh()->getAttributes();
                $this->patch(route($route, $target))->assertForbidden()
                    ->assertSee('Bạn không có quyền truy cập trang này');
                $this->assertSame($snapshot, $target->fresh()->getAttributes());
            }

            $this->patch(route($route, 999999))->assertNotFound();
        }
    }

    public function test_role_changes_between_user_and_coach_and_preserves_other_fields(): void
    {
        $target = User::factory()->inactive()->create();
        $before = $target->fresh();
        $this->actingAs(User::factory()->admin()->create());

        $this->patch(route('admin.users.toggle-role', $target), ['expected_role' => 'user', 'role' => 'admin', 'is_active' => true])
            ->assertRedirect(route('admin.users.index'))->assertSessionHas('success');

        $this->assertSame(User::ROLE_COACH, $target->refresh()->role);
        $this->assertSame($before->only(['is_active', 'name', 'email', 'password', 'remember_token']),
            $target->only(['is_active', 'name', 'email', 'password', 'remember_token']));

        $this->patch(route('admin.users.toggle-role', $target))
            ->assertRedirect(route('admin.users.index'))->assertSessionHas('success');
        $this->assertSame(User::ROLE_USER, $target->fresh()->role);
    }

    public function test_duplicate_toggles_from_a_stale_page_leave_the_new_value_intact(): void
    {
        $target = User::factory()->create();
        $this->actingAs(User::factory()->admin()->create());
        $status = route('admin.users.toggle-status', $target);
        $role = route('admin.users.toggle-role', $target);

        $this->patch($status, ['expected_active' => '1'])->assertSessionHas('success');
        $this->patch($status, ['expected_active' => '1'])
            ->assertRedirect(route('admin.users.index'))->assertSessionHas('warning');
        $this->assertFalse($target->fresh()->is_active);
        $this->get(route('admin.users.index'))->assertSee('Thông tin tài khoản đã thay đổi.');

        $this->patch($role, ['expected_role' => 'user'])->assertSessionHas('success');
        $this->patch($role, ['expected_role' => 'user'])
            ->assertRedirect(route('admin.users.index'))->assertSessionHas('warning');
        $this->assertSame(User::ROLE_COACH, $target->fresh()->role);
    }

    public function test_invalid_expected_values_are_rejected_and_shown_in_the_list(): void
    {
        $target = User::factory()->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->patch(route('admin.users.toggle-status', $target), ['expected_active' => 'unexpected'])
            ->assertRedirect(route('admin.users.index'))->assertSessionHasErrors('expected_active');
        $this->get(route('admin.users.index'))->assertSee('Trạng thái tài khoản trong yêu cầu không hợp lệ.');
        $this->patch(route('admin.users.toggle-role', $target), ['expected_role' => 'admin'])
            ->assertRedirect(route('admin.users.index'))->assertSessionHasErrors('expected_role');
        $this->get(route('admin.users.index'))->assertSee('Vai trò tài khoản trong yêu cầu không hợp lệ.');

        $this->assertTrue($target->fresh()->is_active);
        $this->assertSame(User::ROLE_USER, $target->fresh()->role);
    }

    public function test_locking_kicks_a_member_logged_in_through_the_real_login_route(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $cookie = $this->login($member);

        $this->sendMemberCookie($cookie);
        $this->get(route('health.profile.edit'))->assertOk();

        $this->asAdminPatch($admin, route('admin.users.toggle-status', $member), ['expected_active' => '1'])
            ->assertSessionHas('success');

        $this->sendMemberCookie($cookie);
        $this->get(route('health.profile.edit'))->assertRedirect(route('login'))->assertSessionHas('account_locked');
        $this->assertGuest();
    }

    public function test_coach_access_changes_on_the_next_request_of_the_same_session(): void
    {
        Route::middleware(['web', 'auth', 'role:coach'])->get('/__test/admin/coach', fn () => 'coach area');
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $cookie = $this->login($member);

        $this->sendMemberCookie($cookie);
        $this->get('/__test/admin/coach')->assertForbidden();

        $this->asAdminPatch($admin, route('admin.users.toggle-role', $member), ['expected_role' => 'user'])
            ->assertSessionHas('success');

        $this->sendMemberCookie($cookie);
        $this->get('/__test/admin/coach')->assertOk()->assertSee('coach area');

        $this->asAdminPatch($admin, route('admin.users.toggle-role', $member), ['expected_role' => 'coach'])
            ->assertSessionHas('success');

        $this->sendMemberCookie($cookie);
        $this->get('/__test/admin/coach')->assertForbidden();
    }

    private function login(User $user): string
    {
        $response = $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        return $response->getCookie(config('session.cookie'), false)->getValue();
    }

    private function sendMemberCookie(string $cookie): void
    {
        $this->app['auth']->forgetGuards();
        $this->withUnencryptedCookie(config('session.cookie'), $cookie);
    }

    private function asAdminPatch(User $admin, string $url, array $fields): TestResponse
    {
        $this->unencryptedCookies = [];
        $this->app['auth']->forgetGuards();

        return $this->actingAs($admin)->patch($url, $fields)->assertRedirect(route('admin.users.index'));
    }
}
