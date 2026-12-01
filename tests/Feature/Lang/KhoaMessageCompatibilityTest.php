<?php

namespace Tests\Feature\Lang;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KhoaMessageCompatibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_wrong_credentials_set_the_original_error(): void
    {
        $this->postJson(route('login.submit'), ['email' => 'missing@healthapp.test', 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.auth.0', 'Email hoặc mật khẩu không đúng.');
    }

    public function test_locked_account_keeps_the_original_error_key_and_message(): void
    {
        $locked = User::factory()->inactive()->create();

        $this->postJson(route('login.submit'), ['email' => $locked->email, 'password' => 'password'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.account_locked.0', 'Vui lòng liên hệ quản trị viên.')
            ->assertJsonMissingPath('errors.auth');
    }

    public function test_throttle_message_reports_the_actual_second_count(): void
    {
        $this->freezeTime();
        $credentials = ['email' => 'missing@healthapp.test', 'password' => 'wrong'];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson(route('login.submit'), $credentials)->assertUnprocessable();
        }

        $this->travel(13)->seconds();
        $this->postJson(route('login.submit'), $credentials)
            ->assertUnprocessable()
            ->assertJsonPath('errors.auth.0', 'Bạn đã thử đăng nhập quá nhiều lần. Vui lòng thử lại sau 47 giây.');
    }

    public function test_duplicate_registration_keeps_the_original_message(): void
    {
        $existing = User::factory()->create();

        $this->postJson(route('register.submit'), [
            'name' => 'Người tập',
            'email' => $existing->email,
            'password' => 'abcdef',
            'password_confirmation' => 'abcdef',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Email này đã được đăng ký.');
    }

    public function test_auth_validation_retains_the_existing_laravel_wording(): void
    {
        $this->postJson(route('login.submit'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'The email field is required.')
            ->assertJsonPath('errors.password.0', 'The password field is required.');

        $this->postJson(route('register.submit'), [
            'name' => str_repeat('a', 101),
            'email' => 'new@healthapp.test',
            'password' => 'abcdef',
            'password_confirmation' => 'abcdef',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'The name field must not be greater than 100 characters.');

        $this->actingAs(User::factory()->create());

        $this->putJson(route('password.change.update'), [
            'current_password' => 'wrong',
            'password' => 'abcdef',
            'password_confirmation' => 'abcdef',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.current_password.0', 'The password is incorrect.');

        $this->putJson(route('password.change.update'), [
            'current_password' => 'password',
            'password' => 'a',
            'password_confirmation' => 'a',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.password.0', 'The password field must be at least 6 characters.');

        $this->putJson(route('password.change.update'), [
            'current_password' => 'password',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.password.0', 'The password field and current password must be different.');
    }

    public function test_profile_range_errors_keep_the_original_numbers_and_attribute_labels(): void
    {
        $this->actingAs(User::factory()->create())
            ->putJson(route('health.profile.update'), [
                'height_cm' => '99',
                'current_weight_kg' => '70',
                'target_weight_kg' => '70',
                'birth_date' => now()->subYears(25)->toDateString(),
                'gender' => 'male',
                'activity_level' => 'moderate',
                'goal' => 'maintain',
                'water_goal_ml' => '2000',
            ])->assertUnprocessable()
            ->assertJsonPath('errors.height_cm.0', 'The chiều cao field must be between 100 and 250.');
    }

    public function test_future_weight_log_keeps_the_original_message(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('health.weights.store'), ['log_date' => now()->tomorrow()->toDateString(), 'weight_kg' => 70])
            ->assertUnprocessable()
            ->assertJsonPath('errors.log_date.0', 'Ngày đo không được ở tương lai.');
    }

    public function test_admin_target_is_still_forbidden_with_the_framework_message(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->patchJson(route('admin.users.toggle-status', $admin), ['expected_active' => '1'])
            ->assertForbidden()
            ->assertJsonPath('message', 'This action is unauthorized.');
    }
}
