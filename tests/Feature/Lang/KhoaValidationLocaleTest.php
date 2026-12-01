<?php

namespace Tests\Feature\Lang;

use App\Http\Requests\Admin\ToggleAccountRequest;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Health\FilterWeightLogsRequest;
use App\Http\Requests\Health\SaveHealthProfileRequest;
use App\Http\Requests\Health\StoreWeightLogRequest;
use App\Models\User;
use App\Rules\BcryptPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationRuleParser;
use Tests\TestCase;

class KhoaValidationLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_khoa_form_rules_and_overrides_have_vietnamese_messages(): void
    {
        $this->assertSame('vi', app()->getLocale());
        $user = User::factory()->create();
        $forms = [
            'login.submit' => LoginRequest::class,
            'register.submit' => RegisterRequest::class,
            'password.change.update' => ChangePasswordRequest::class,
            'health.profile.update' => SaveHealthProfileRequest::class,
            'health.weights.store' => StoreWeightLogRequest::class,
            'health.weights.index' => FilterWeightLogsRequest::class,
            'admin.users.toggle-status' => ToggleAccountRequest::class,
            'admin.users.toggle-role' => ToggleAccountRequest::class,
        ];

        foreach ($forms as $routeName => $class) {
            $route = Route::getRoutes()->getByName($routeName);
            $form = $class::create(route($routeName, str_starts_with($routeName, 'admin.') ? $user : []), $route->methods()[0], [
                'from' => '2026-01-01',
            ]);
            $form->setUserResolver(fn () => $user);
            $form->setRouteResolver(fn () => $route);

            $rules = ValidationRuleParser::filterConditionalRules($form->rules(), $form->all());
            $labels = $form->attributes() + trans('validation.attributes');

            foreach ($rules as $attribute => $attributeRules) {
                $this->assertArrayHasKey($attribute, $labels, $class);

                foreach ($attributeRules as $rule) {
                    if ($rule instanceof BcryptPassword) {
                        continue; // Exercised with invalid values below.
                    }

                    [$ruleName] = ValidationRuleParser::parse((string) $rule);
                    $ruleKey = Str::snake($ruleName);
                    if (in_array($ruleKey, ['', 'bail', 'nullable', 'sometimes', 'exclude'], true)) {
                        continue;
                    }

                    $this->assertVietnameseMessages('validation.'.$ruleKey, trans('validation.'.$ruleKey));
                }
            }

            foreach ($form->messages() as $key => $message) {
                $this->assertVietnameseMessages($key, $message);
            }
        }

        // PHP upload failures are injected by the validator before it evaluates the file rules.
        $this->assertVietnameseMessages('validation.uploaded', trans('validation.uploaded'));
        $this->assertSame('xác nhận mật khẩu', trans('validation.attributes.password_confirmation'));
    }

    public function test_bcrypt_validation_preserves_both_original_messages(): void
    {
        $passwords = [
            [str_repeat('a', 73), 'Mật khẩu được dùng tối đa 72 byte.'],
            ["before\0after", 'Mật khẩu chứa ký tự không hợp lệ.'],
        ];

        foreach ($passwords as [$password, $expected]) {
            $errors = Validator::make(['password' => $password], ['password' => [new BcryptPassword]])->errors();
            $this->assertSame($expected, $errors->first('password'));
        }
    }

    public function test_php_upload_failure_has_a_distinct_vietnamese_message(): void
    {
        $user = User::factory()->create();
        $avatar = new UploadedFile(
            base_path('tests/Fixtures/Health/avatar.png'),
            'avatar.png',
            'image/png',
            UPLOAD_ERR_INI_SIZE,
            true,
        );

        $this->actingAs($user)
            ->from(route('health.profile.edit'))
            ->put(route('health.profile.update'), [
                'height_cm' => 170,
                'current_weight_kg' => 70,
                'target_weight_kg' => 67,
                'birth_date' => now()->subYears(25)->toDateString(),
                'gender' => 'male',
                'activity_level' => 'moderate',
                'goal' => 'maintain',
                'water_goal_ml' => 2000,
                'avatar' => $avatar,
            ])->assertRedirect(route('health.profile.edit'))
            ->assertSessionHasErrors(['avatar' => 'Không thể tải ảnh đại diện lên.']);
    }

    public function test_switching_to_english_still_resolves_framework_and_existing_module_messages(): void
    {
        $this->assertSame('en', config('app.fallback_locale'));
        app()->setLocale('en');

        $this->postJson(route('login.submit'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'The email field is required.');

        $this->postJson(route('login.submit'), ['email' => 'missing@healthapp.test', 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.auth.0', 'Email hoặc mật khẩu không đúng.');
    }

    private function assertVietnameseMessages(string $key, string|array $messages): void
    {
        foreach (Arr::flatten((array) $messages) as $message) {
            $this->assertNotSame($key, $message);
            $this->assertMatchesRegularExpression('/[^\x00-\x7F]/u', $message, $key);
            $this->assertDoesNotMatchRegularExpression('/\b(?:the .+? field|must|required|failed to upload)\b/iu', $message, $key);
        }
    }
}
