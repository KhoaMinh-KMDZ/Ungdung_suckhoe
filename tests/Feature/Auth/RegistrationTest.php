<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_form_is_for_guests_and_contains_a_csrf_token(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('action="'.route('register.submit').'"', false);

        $this->actingAs(User::factory()->create());
        $this->get(route('register'))->assertRedirect(route('home'));
        $this->post(route('register.submit'), $this->registrationData())->assertRedirect(route('home'));
    }

    public function test_registration_hashes_the_password_and_ignores_submitted_role_and_status(): void
    {
        $sessionCookie = config('session.cookie');
        $form = $this->get(route('register'))->assertOk();
        $guestSession = session()->getId();
        $this->withUnencryptedCookie($sessionCookie, $form->getCookie($sessionCookie, false)->getValue());
        $this->app['auth']->forgetGuards();

        $response = $this->post(route('register.submit'), $this->registrationData([
            'email' => '  MEMBER@healthapp.test  ',
            'role' => User::ROLE_ADMIN,
            'is_active' => false,
        ]))->assertRedirect(route('home'));

        $user = User::where('email', 'member@healthapp.test')->sole();

        $this->assertSame(User::ROLE_USER, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNotSame('pass12', $user->password);
        $this->assertTrue(Hash::check('pass12', $user->password));
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($guestSession, session()->getId());

        $this->withUnencryptedCookie($sessionCookie, $response->getCookie($sessionCookie, false)->getValue());
        $this->app['auth']->forgetGuards();
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Xin chào, Thành viên FitTrack!')
            ->assertSee('href="'.route('password.change').'"', false)
            ->assertSee('action="'.route('logout').'"', false);
    }

    public function test_duplicate_email_is_rejected_after_normalization(): void
    {
        User::factory()->create(['email' => 'member@healthapp.test']);

        $this->from(route('register'))->post(route('register.submit'), $this->registrationData([
            'email' => '  MEMBER@HEALTHAPP.TEST  ',
        ]))->assertRedirect(route('register'))
            ->assertSessionHasErrors('email')
            ->assertSessionHasInput('email', 'MEMBER@HEALTHAPP.TEST');

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    #[DataProvider('invalidInputs')]
    public function test_invalid_registration_is_rejected(array $overrides, string $error): void
    {
        $this->from(route('register'))->post(route('register.submit'), $this->registrationData($overrides))
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors($error);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public static function invalidInputs(): array
    {
        return [
            'blank name' => [['name' => ''], 'name'],
            'long name' => [['name' => str_repeat('a', 101)], 'name'],
            'invalid email' => [['email' => 'member'], 'email'],
            'long email' => [['email' => str_repeat('a', 60).'@'.str_repeat('b', 50).'.'.str_repeat('c', 40).'.test'], 'email'],
            'short password' => [['password' => '12345', 'password_confirmation' => '12345'], 'password'],
            'long ASCII password' => [['password' => str_repeat('a', 73), 'password_confirmation' => str_repeat('a', 73)], 'password'],
            'long UTF-8 password' => [['password' => str_repeat('ă', 37), 'password_confirmation' => str_repeat('ă', 37)], 'password'],
            'null byte' => [['password' => "abc\0def", 'password_confirmation' => "abc\0def"], 'password'],
            'mismatched confirmation' => [['password_confirmation' => 'different'], 'password'],
        ];
    }

    public function test_validation_keeps_names_and_emails_in_old_input_but_omits_passwords(): void
    {
        $this->from(route('register'))->post(route('register.submit'), $this->registrationData([
            'password_confirmation' => 'different',
        ]))->assertSessionHasInput('name', 'Thành viên FitTrack')
            ->assertSessionHasInput('email', 'member@healthapp.test')
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');
    }

    public function test_passwords_with_exactly_72_bytes_are_accepted(): void
    {
        $password = str_repeat('ă', 36);

        $this->post(route('register.submit'), $this->registrationData([
            'password' => $password,
            'password_confirmation' => $password,
        ]))->assertRedirect(route('home'));

        $this->assertTrue(Hash::check($password, User::sole()->password));
    }

    private function registrationData(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Thành viên FitTrack',
            'email' => 'member@healthapp.test',
            'password' => 'pass12',
            'password_confirmation' => 'pass12',
        ], $overrides);
    }
}
