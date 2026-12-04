<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\AccountManagementService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SessionRevocationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['session.driver' => 'database']);
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
    }

    public function test_changing_password_keeps_the_current_device_and_revokes_other_devices(): void
    {
        $member = User::factory()->create();
        $anotherMember = User::factory()->create();
        $current = $this->login($member, remember: true);
        $otherDevice = $this->login($member, remember: true);
        $unrelated = $this->login($anotherMember);
        $oldToken = $member->fresh()->remember_token;

        $this->assertDatabaseHas('sessions', ['id' => $otherDevice['id'], 'user_id' => $member->id]);

        $this->useCookies($current['cookies']);
        $changed = $this->put(route('password.change.update'), $this->passwordData())
            ->assertRedirect(route('password.change'))
            ->assertSessionHas('success');

        $currentAfterChange = $this->browserSession($changed, remember: true);
        $rememberName = Auth::guard()->getRecallerName();

        $this->assertNotSame($oldToken, $member->fresh()->remember_token);
        $this->assertNotSame($current['id'], $currentAfterChange['id']);
        $this->assertDatabaseMissing('sessions', ['id' => $current['id']]);
        $this->assertDatabaseMissing('sessions', ['id' => $otherDevice['id']]);
        $this->assertDatabaseHas('sessions', ['id' => $currentAfterChange['id'], 'user_id' => $member->id]);
        $this->assertDatabaseHas('sessions', ['id' => $unrelated['id'], 'user_id' => $anotherMember->id]);

        $this->useCookies($currentAfterChange['cookies']);
        $this->get(route('health.profile.edit'))->assertOk();
        $this->assertAuthenticatedAs($member);

        $this->useCookies($otherDevice['cookies']);
        $this->get(route('health.profile.edit'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->useCookies([$rememberName => $otherDevice['cookies'][$rememberName]]);
        $this->get(route('health.profile.edit'))->assertRedirect(route('login'));

        $this->useCookies([$rememberName => $currentAfterChange['cookies'][$rememberName]]);
        $this->get(route('health.profile.edit'))->assertOk();
        $this->assertAuthenticatedAs($member);

        $this->useCookies($unrelated['cookies']);
        $this->get(route('health.profile.edit'))->assertOk();
        $this->assertAuthenticatedAs($anotherMember);
    }

    public function test_invalid_password_change_preserves_existing_sessions(): void
    {
        $member = User::factory()->create();
        $current = $this->login($member);
        $otherDevice = $this->login($member, remember: true);
        $before = $member->fresh();

        $this->useCookies($current['cookies']);
        $this->from(route('password.change'))->put(route('password.change.update'), [
            ...$this->passwordData(),
            'current_password' => 'invalid',
        ])->assertRedirect(route('password.change'))->assertSessionHasErrors('current_password');

        $this->assertSame($before->password, $member->fresh()->password);
        $this->assertSame($before->remember_token, $member->fresh()->remember_token);
        $this->assertDatabaseHas('sessions', ['id' => $otherDevice['id'], 'user_id' => $member->id]);

        $this->useCookies($otherDevice['cookies']);
        $this->get(route('health.profile.edit'))->assertOk();
    }

    public function test_lock_then_unlock_does_not_restore_any_previous_session_or_remember_cookie(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $adminSession = $this->login($admin);
        $firstDevice = $this->login($member, remember: true);
        $secondDevice = $this->login($member);
        $rememberName = Auth::guard()->getRecallerName();
        $oldToken = $member->fresh()->remember_token;
        $toggleStatus = route('admin.users.toggle-status', $member);

        $this->assertDatabaseHas('sessions', ['id' => $firstDevice['id'], 'user_id' => $member->id]);
        $this->assertDatabaseHas('sessions', ['id' => $secondDevice['id'], 'user_id' => $member->id]);

        $this->useCookies($adminSession['cookies']);
        $this->patch($toggleStatus, ['expected_active' => '1'])
            ->assertRedirect(route('admin.users.index'))->assertSessionHas('success');

        $tokenAfterLock = $member->fresh()->remember_token;
        $this->assertFalse($member->fresh()->is_active);
        $this->assertNotSame($oldToken, $tokenAfterLock);
        $this->assertDatabaseMissing('sessions', ['user_id' => $member->id]);
        $this->assertDatabaseHas('sessions', ['id' => $adminSession['id'], 'user_id' => $admin->id]);

        // Thử đăng nhập từ một trình duyệt mới, không dùng lại các phiên đang được kiểm.
        $this->useCookies([]);
        $this->from(route('login'))->post(route('login.submit'), ['email' => $member->email, 'password' => 'password'])
            ->assertRedirect(route('login'))->assertSessionHasErrors('account_locked');

        $this->useCookies($adminSession['cookies']);
        $this->patch($toggleStatus, ['expected_active' => '0'])
            ->assertRedirect(route('admin.users.index'))->assertSessionHas('success');

        $this->assertTrue($member->fresh()->is_active);
        $this->assertSame($tokenAfterLock, $member->fresh()->remember_token);

        foreach ([
            $firstDevice['cookies'],
            $secondDevice['cookies'],
            [$rememberName => $firstDevice['cookies'][$rememberName]],
        ] as $oldCookies) {
            $this->useCookies($oldCookies);
            $this->get(route('health.profile.edit'))->assertRedirect(route('login'));
            $this->assertGuest();
        }

        $freshSession = $this->login($member, remember: true);
        $this->useCookies($freshSession['cookies']);
        $this->get(route('health.profile.edit'))->assertOk();
        $this->assertAuthenticatedAs($member);
    }

    public function test_failed_database_session_deletion_rolls_back_the_lock_and_token_rotation(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $memberSession = $this->login($member, remember: true);
        $oldToken = $member->fresh()->remember_token;
        $sessionTable = config('session.table');

        config(['session.table' => 'missing_sessions_for_revocation']);
        try {
            app(AccountManagementService::class)->toggleStatus($admin, $member, true);
            $this->fail('Expected the revocation query to fail.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('missing_sessions_for_revocation', $exception->getSql());
        } finally {
            config(['session.table' => $sessionTable]);
        }

        $this->assertTrue($member->fresh()->is_active);
        $this->assertSame($oldToken, $member->fresh()->remember_token);
        $this->assertDatabaseHas('sessions', ['id' => $memberSession['id'], 'user_id' => $member->id]);
    }

    private function login(User $user, bool $remember = false): array
    {
        $this->useCookies([]);
        $response = $this->post(route('login.submit'), [
            'email' => $user->email, 'password' => 'password', 'remember' => $remember ? '1' : '0',
        ])->assertRedirect(route($user->role === User::ROLE_ADMIN ? 'admin.dashboard' : 'dashboard'));

        return $this->browserSession($response, $remember);
    }

    private function browserSession(TestResponse $response, bool $remember): array
    {
        $name = config('session.cookie');
        $cookies = [$name => $response->getCookie($name, false)->getValue()];

        if ($remember) {
            $name = Auth::guard()->getRecallerName();
            $response->assertCookie($name);
            $cookies[$name] = $response->getCookie($name, false)->getValue();
        }

        return ['cookies' => $cookies, 'id' => session()->getId()];
    }

    private function useCookies(array $cookies): void
    {
        // Mỗi browser có bộ nhớ request riêng. Phiên trong DB vẫn được nạp từ cookie của browser đó.
        $this->flushSession();
        $this->unencryptedCookies = [];
        $this->withUnencryptedCookies($cookies);
        $this->app['auth']->forgetGuards();
        $this->app->forgetInstance('auth.driver');
    }

    private function passwordData(): array
    {
        return [
            'current_password' => 'password',
            'password' => 'replacement-password',
            'password_confirmation' => 'replacement-password',
        ];
    }
}
