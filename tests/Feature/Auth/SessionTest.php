<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SessionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth'])->get('/__test/auth/private', fn () => 'private');
    }

    public function test_account_locked_after_real_login_loses_its_session_on_the_next_request(): void
    {
        $user = User::factory()->create();
        $this->continueWithSession($this->login($user));
        $privateUrl = url('/__test/auth/private');

        $response = $this->get($privateUrl)->assertOk();
        $this->continueWithSession($response);

        $user->forceFill(['is_active' => false])->save();

        $response = $this->get($privateUrl)->assertRedirect(route('login'))
            ->assertSessionHas('account_locked')
            ->assertSessionMissing(Auth::guard()->getName());
        $this->assertGuest();

        $this->continueWithSession($response);
        $this->get(route('login'))->assertOk()->assertSee('Tài khoản đã bị khóa:');
        $this->continueWithSession($response);
        $this->get($privateUrl)->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_inactive_user_is_rejected_even_when_already_on_the_guard(): void
    {
        $this->actingAs(User::factory()->inactive()->create())
            ->get(url('/__test/auth/private'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('account_locked');

        $this->assertGuest();
    }

    public function test_remember_cookie_restores_authentication_without_a_session(): void
    {
        $user = User::factory()->create(['remember_token' => null]);
        $cookieName = Auth::guard()->getRecallerName();
        $response = $this->login($user, remember: true)->assertCookie($cookieName);

        $this->assertNotNull($user->fresh()->remember_token);
        $this->sendOnlyRememberCookie($response, $cookieName);

        $this->get(url('/__test/auth/private'))->assertOk();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Auth::guard()->viaRemember());
    }

    public function test_remember_cookie_does_not_restore_a_locked_account(): void
    {
        $user = User::factory()->create(['remember_token' => null]);
        $cookieName = Auth::guard()->getRecallerName();
        $response = $this->login($user, remember: true)->assertCookie($cookieName);

        $user->forceFill(['is_active' => false])->save();
        $this->sendOnlyRememberCookie($response, $cookieName);

        $this->get(url('/__test/auth/private'))->assertRedirect(route('login'))
            ->assertSessionHas('account_locked')
            ->assertSessionMissing(Auth::guard()->getName());

        $this->assertGuest();
    }

    public function test_login_without_remember_leaves_no_recaller_cookie_or_token(): void
    {
        $user = User::factory()->create(['remember_token' => null]);

        $this->login($user)->assertCookieMissing(Auth::guard()->getRecallerName());

        $this->assertNull($user->fresh()->remember_token);
    }

    public function test_logout_invalidates_the_session_csrf_token_and_remember_cookie(): void
    {
        $user = User::factory()->create(['remember_token' => null]);
        $cookieName = Auth::guard()->getRecallerName();
        $loginResponse = $this->login($user, remember: true);
        $previousRememberToken = $user->fresh()->remember_token;
        $previousSession = session()->getId();
        $previousCsrfToken = session()->token();
        $this->continueWithSession($loginResponse);
        $this->withUnencryptedCookie($cookieName, $loginResponse->getCookie($cookieName, false)->getValue());

        $this->post(route('logout'))->assertRedirect(route('home'))
            ->assertCookieExpired($cookieName)
            ->assertSessionMissing(Auth::guard()->getName());
        $this->assertGuest();
        $this->assertNotSame($previousSession, session()->getId());
        $this->assertNotSame($previousCsrfToken, session()->token());
        $this->assertNotSame($previousRememberToken, $user->fresh()->remember_token);

        $this->sendOnlyRememberCookie($loginResponse, $cookieName);
        $this->get(url('/__test/auth/private'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_get_logout_is_not_allowed_and_post_requires_authentication(): void
    {
        $this->get(route('logout'))->assertMethodNotAllowed();
        $this->post(route('logout'))->assertRedirect(route('login'));
    }

    private function login(User $user, bool $remember = false): TestResponse
    {
        $credentials = ['email' => $user->email, 'password' => 'password'];

        if ($remember) {
            $credentials['remember'] = '1';
        }

        return $this->post(route('login.submit'), $credentials)->assertRedirect(route('dashboard'));
    }

    private function continueWithSession(TestResponse $response): void
    {
        $cookieName = config('session.cookie');
        $this->withUnencryptedCookie($cookieName, $response->getCookie($cookieName, false)->getValue());
        $this->app['auth']->forgetGuards();
    }

    private function sendOnlyRememberCookie(TestResponse $response, string $cookieName): void
    {
        $this->flushSession();
        $this->unencryptedCookies = [];
        $this->withUnencryptedCookie($cookieName, $response->getCookie($cookieName, false)->getValue());
        $this->app['auth']->forgetGuards();
    }
}
