<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'member@gmail.com';

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('auth.login:'.hash('sha256', self::EMAIL.'|127.0.0.1'));
        Route::middleware(['web', 'auth'])->get('/__test/auth/private', fn () => 'private');
    }

    public function test_login_normalizes_the_email_and_regenerates_the_guest_session(): void
    {
        $user = User::factory()->create(['email' => self::EMAIL]);
        $sessionCookie = config('session.cookie');
        $response = $this->get(route('login'))
            ->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('action="'.route('login.submit').'"', false);
        $guestSession = session()->getId();

        $this->withUnencryptedCookie($sessionCookie, $response->getCookie($sessionCookie, false)->getValue());
        $this->app['auth']->forgetGuards();
        $response = $this->post(route('login.submit'), [
            'email' => '  MEMBER@GMAIL.COM  ',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($guestSession, session()->getId());

        $this->withUnencryptedCookie($sessionCookie, $response->getCookie($sessionCookie, false)->getValue());
        $this->app['auth']->forgetGuards();
        $this->get(route('login'))->assertRedirect(route('dashboard'));
        $this->post(route('login.submit'), [])->assertRedirect(route('dashboard'));
    }

    public function test_unknown_email_and_wrong_password_have_the_same_error(): void
    {
        User::factory()->create(['email' => self::EMAIL]);

        foreach ([self::EMAIL, 'unknown@gmail.com'] as $email) {
            $this->from(route('login'))->post(route('login.submit'), [
                'email' => $email,
                'password' => 'incorrect',
            ])->assertRedirect(route('login'))
                ->assertSessionHasErrors(['auth' => 'Email hoặc mật khẩu không đúng.'])
                ->assertSessionDoesntHaveErrors('account_locked')
                ->assertSessionMissing('account_locked');

            $this->assertGuest();
        }
    }

    public function test_locked_account_displays_the_notice_only_for_the_correct_password(): void
    {
        $user = User::factory()->inactive()->create(['email' => self::EMAIL]);

        $this->from(route('login'))->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'wrong',
        ])->assertSessionHasErrors(['auth' => 'Email hoặc mật khẩu không đúng.'])
            ->assertSessionDoesntHaveErrors('account_locked');

        $this->get(route('login'))->assertDontSee('Tài khoản đã bị khóa:');
        $this->assertGuest();

        $this->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('account_locked')->assertSessionDoesntHaveErrors('auth');

        $this->get(route('login'))->assertSee('Tài khoản đã bị khóa:');
        $this->assertGuest();
    }

    public function test_sixth_attempt_in_a_minute_is_blocked_for_the_normalized_email(): void
    {
        User::factory()->create(['email' => self::EMAIL]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('login'))->post(route('login.submit'), [
                'email' => self::EMAIL,
                'password' => 'wrong',
            ])->assertSessionHasErrors(['auth' => 'Email hoặc mật khẩu không đúng.']);
        }

        $credentials = ['email' => '  MEMBER@GMAIL.COM ', 'password' => 'password'];
        $this->post(route('login.submit'), $credentials)
            ->assertSessionHasErrors('auth');
        $this->get(route('login'))->assertSee('Vui lòng thử lại sau')->assertSee('giây.');
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post(route('login.submit'), $credentials)->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_successful_login_clears_the_failed_attempt_counter(): void
    {
        User::factory()->create(['email' => self::EMAIL]);
        $key = 'auth.login:'.hash('sha256', self::EMAIL.'|127.0.0.1');

        $this->from(route('login'))->post(route('login.submit'), [
            'email' => self::EMAIL,
            'password' => 'wrong',
        ])->assertSessionHasErrors('auth');
        $this->assertSame(1, RateLimiter::attempts($key));

        $this->post(route('login.submit'), [
            'email' => self::EMAIL,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
        $this->assertSame(0, RateLimiter::attempts($key));
    }

    public function test_login_returns_the_user_to_the_intended_page(): void
    {
        $user = User::factory()->create(['email' => self::EMAIL]);
        $privateUrl = url('/__test/auth/private');
        $sessionCookie = config('session.cookie');

        $response = $this->get($privateUrl)->assertRedirect(route('login'));
        $this->withUnencryptedCookie($sessionCookie, $response->getCookie($sessionCookie, false)->getValue());
        $this->app['auth']->forgetGuards();
        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect($privateUrl);
    }
}
