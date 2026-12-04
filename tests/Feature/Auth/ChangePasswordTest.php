<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('password.change'))->assertRedirect(route('login'));
        $this->put(route('password.change.update'))->assertRedirect(route('login'));
    }

    #[DataProvider('layouts')]
    public function test_each_layout_renders_working_password_and_logout_forms(string $role): void
    {
        $response = $this->actingAs(User::factory()->create(['role' => $role]))
            ->get(route('password.change'))
            ->assertOk()
            ->assertSee('Cập nhật mật khẩu');

        foreach ([route('password.change.update'), route('logout')] as $action) {
            $pattern = '/<form method="POST" action="'.preg_quote($action, '/').'"[^>]*>\s*<input[^>]+name="_token"/';
            $this->assertMatchesRegularExpression($pattern, $response->getContent());
        }

        $response->assertSee('name="_method" value="PUT"', false);
    }

    public static function layouts(): array
    {
        return [['user'], ['coach'], ['admin']];
    }

    #[DataProvider('invalidInputs')]
    public function test_invalid_requests_do_not_change_the_password(array $overrides, string $error): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from(route('password.change'))->put(
            route('password.change.update'),
            array_replace($this->passwordData(), $overrides),
        )->assertRedirect(route('password.change'))
            ->assertSessionHasErrors($error)
            ->assertSessionMissing('_old_input.current_password')
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');

        $this->assertSame($user->password, $user->fresh()->password);
    }

    public static function invalidInputs(): array
    {
        return [
            'wrong current password' => [['current_password' => 'wrong'], 'current_password'],
            'short password' => [['password' => '12345', 'password_confirmation' => '12345'], 'password'],
            'long UTF-8 password' => [['password' => str_repeat('ă', 37), 'password_confirmation' => str_repeat('ă', 37)], 'password'],
            'mismatched confirmation' => [['password_confirmation' => 'different'], 'password'],
            'same password' => [['password' => 'password', 'password_confirmation' => 'password'], 'password'],
        ];
    }

    public function test_password_change_keeps_the_user_authenticated_and_requires_the_new_password_next_time(): void
    {
        $user = User::factory()->create();
        $sessionCookie = config('session.cookie');
        $login = $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $previousSession = session()->getId();
        $this->withUnencryptedCookie($sessionCookie, $login->getCookie($sessionCookie, false)->getValue());
        $this->app['auth']->forgetGuards();

        $change = $this->put(route('password.change.update'), $this->passwordData())
            ->assertRedirect(route('password.change'))
            ->assertSessionHas('success', 'Đã cập nhật mật khẩu.');

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertNotSame($previousSession, session()->getId());

        $this->withUnencryptedCookie($sessionCookie, $change->getCookie($sessionCookie, false)->getValue());
        $this->app['auth']->forgetGuards();
        $this->get(route('password.change'))->assertOk()->assertSee('Đã cập nhật mật khẩu.');
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->unencryptedCookies = [];
        $this->app['auth']->forgetGuards();

        $this->from(route('login'))->post(route('login.submit'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('auth');
        $this->assertGuest();

        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'new-password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    private function passwordData(): array
    {
        return [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ];
    }
}
