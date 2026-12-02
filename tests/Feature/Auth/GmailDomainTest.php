<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GmailDomainTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('nonGmailAddresses')]
    public function test_both_forms_reject_other_domains_as_an_email_field_error(string $email): void
    {
        User::factory()->create(['email' => $email]);

        $error = 'Vui lòng nhập địa chỉ email kết thúc bằng @gmail.com.';
        $this->from(route('login'))
            ->post(route('login.submit'), ['email' => $email, 'password' => 'password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => $error]);
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('id="email_error"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('form-control is-invalid');

        $this->from(route('register'))->post(route('register.submit'), [
            'name' => 'Tài khoản kiểm thử',
            'email' => $email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email' => $error]);
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('id="email_error"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('form-control is-invalid');

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public static function nonGmailAddresses(): array
    {
        return [
            'other provider' => ['member@yahoo.com'],
            'old demo domain' => ['member@healthapp.test'],
            'lookalike domain' => ['member@notgmail.com'],
            'gmail prefix' => ['member@gmail.com.example.org'],
            'gmail subdomain' => ['member@sub.gmail.com'],
        ];
    }
}
