<?php

namespace Tests\Feature\Health;

use App\Models\HealthProfile;
use App\Models\User;
use App\Models\WeightLog;
use App\Services\HealthCalculatorService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-01 10:00', 'Asia/Ho_Chi_Minh'));
    }

    public function test_profile_requires_authentication(): void
    {
        $this->get(route('health.profile.edit'))->assertRedirect(route('login'));
        $this->put(route('health.profile.update'))->assertRedirect(route('login'));
    }

    #[DataProvider('roles')]
    public function test_each_active_role_can_open_its_own_profile(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user)->get(route('health.profile.edit'))
            ->assertOk()
            ->assertSee('multipart/form-data')
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('name="_token"', false);
    }

    public static function roles(): array
    {
        return [['user'], ['coach'], ['admin']];
    }

    public function test_profile_saves_derived_fields_and_ignores_extra_users_and_metrics(): void
    {
        $user = User::factory()->create();
        $other = HealthProfile::factory()->create(['current_weight_kg' => 123.4]);

        $this->actingAs($user)->put(route('health.profile.update'), $this->fields([
            'user_id' => $other->user_id,
            'bmi' => 999,
            'bmr' => 999,
            'tdee' => 999,
            'target_calories' => 999,
        ]))->assertRedirect(route('health.profile.edit'))
            ->assertSessionHas('success');

        $profile = $user->healthProfile()->sole();
        $this->assertSame(['75.0', '25.4', '1695.0', '2627.3', '2127.3'], $this->metrics($profile));

        $this->get(route('health.profile.edit'))->assertOk()
            ->assertSee('25.4')->assertSee('Thừa cân')
            ->assertSee('1.695')->assertSee('2.627')->assertSee('2.127')
            ->assertDontSee('123.4');

        $this->put(route('health.profile.update'), $this->fields(['water_goal_ml' => 2100]))
            ->assertRedirect(route('health.profile.edit'));

        $this->assertSame(2100, $profile->fresh()->water_goal_ml);
        $this->assertSame('123.4', $other->fresh()->current_weight_kg);
        $this->assertDatabaseCount('health_profiles', 2);
    }

    public function test_latest_log_controls_the_first_profile_and_later_updates(): void
    {
        $user = User::factory()->create();
        WeightLog::factory()->for($user)->create(['log_date' => '2026-11-30', 'weight_kg' => 75]);
        WeightLog::factory()->for($user)->create(['log_date' => '2026-11-27', 'weight_kg' => 91]);

        $response = $this->actingAs($user)->get(route('health.profile.edit'))
            ->assertOk()
            ->assertSee('30/11/2026')
            ->assertSee('Cập nhật ở nhật ký cân nặng');
        $this->assertMatchesRegularExpression('/<input[^>]+name="current_weight_kg"[^>]+value="75\.0"[^>]+readonly/', $response->getContent());

        $data = $this->fields();
        unset($data['current_weight_kg']);
        $this->put(route('health.profile.update'), $data)->assertRedirect(route('health.profile.edit'));
        $profile = $user->healthProfile()->sole();
        $expected = ['75.0', '25.4', '1695.0', '2627.3', '2127.3'];
        $this->assertSame($expected, $this->metrics($profile));

        $this->put(route('health.profile.update'), $this->fields(['current_weight_kg' => ['forged']]))
            ->assertRedirect(route('health.profile.edit'))
            ->assertSessionHasNoErrors();

        $this->assertSame($expected, $this->metrics($profile->fresh()));
    }

    #[DataProvider('invalidFields')]
    public function test_invalid_profile_values_are_rejected(string $field, mixed $value): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->from(route('health.profile.edit'))->put(
            route('health.profile.update'), $this->fields([$field => $value]),
        )->assertRedirect(route('health.profile.edit'))
            ->assertSessionHasErrors($field)
            ->assertSessionHasInput('height_cm', $field === 'height_cm' ? $value : '172.0');

        $this->assertDatabaseCount('health_profiles', 0);
        $this->get(route('health.profile.edit'))->assertOk();
    }

    public static function invalidFields(): array
    {
        return [
            ['height_cm', '99.9'], ['height_cm', '250.1'], ['height_cm', '172.05'], ['height_cm', ['bad']],
            ['current_weight_kg', null], ['current_weight_kg', '19.9'], ['current_weight_kg', '300.1'], ['current_weight_kg', '70.55'],
            ['target_weight_kg', '19.9'], ['target_weight_kg', '300.1'], ['target_weight_kg', '72.55'],
            ['birth_date', '2026-12-02'], ['birth_date', '2013-12-02'], ['birth_date', '1925-12-01'],
            ['birth_date', '2000-02-30'], ['birth_date', ['bad']],
            ['gender', 'unknown'], ['activity_level', 'running'], ['goal', 'other'],
            ['water_goal_ml', '499'], ['water_goal_ml', '10001'], ['water_goal_ml', '1500.5'],
        ];
    }

    public function test_validation_accepts_both_range_boundaries(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('health.profile.update'), $this->fields([
            'height_cm' => '100', 'current_weight_kg' => '20', 'target_weight_kg' => '20',
            'birth_date' => '2013-12-01', 'water_goal_ml' => '500',
        ]))->assertRedirect(route('health.profile.edit'));

        $this->put(route('health.profile.update'), $this->fields([
            'height_cm' => '250', 'current_weight_kg' => '300', 'target_weight_kg' => '300',
            'birth_date' => '1925-12-02', 'water_goal_ml' => '10000',
        ]))->assertRedirect(route('health.profile.edit'));

        $profile = $user->healthProfile()->sole();
        $this->assertSame('300.0', $profile->current_weight_kg);
        $this->assertSame('1925-12-02', $profile->birth_date->toDateString());
    }

    #[DataProvider('imageTypes')]
    public function test_valid_images_get_generated_paths_and_replace_old_avatar(string $type): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['avatar' => 'avatars/previous.png']);
        Storage::disk('public')->put($user->avatar, 'previous');
        $avatar = new UploadedFile(
            base_path('tests/Fixtures/Health/avatar.'.$type), 'client-file.'.$type, test: true,
        );
        $this->actingAs($user)->post(route('health.profile.update'), $this->fields([
            '_method' => 'PUT',
            'avatar' => $avatar,
        ]))->assertRedirect(route('health.profile.edit'))->assertSessionHasNoErrors();

        $newAvatar = $user->fresh()->avatar;
        $this->assertStringStartsWith('avatars/', $newAvatar);
        $this->assertStringEndsWith('.'.$type, $newAvatar);
        $this->assertStringNotContainsString('client-file', $newAvatar);
        Storage::disk('public')->assertExists($newAvatar);
        Storage::disk('public')->assertMissing('avatars/previous.png');
    }

    public static function imageTypes(): array
    {
        return [['jpg'], ['png'], ['webp']];
    }

    #[DataProvider('invalidImages')]
    public function test_invalid_avatar_content_and_size_are_rejected(string $type, string $content): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $fixture = UploadedFile::fake()->createWithContent($type, $content);
        $file = $type === 'large'
            ? UploadedFile::fake()->createWithContent('large.png', file_get_contents(base_path('tests/Fixtures/Health/avatar.png')))->size(2049)
            : new UploadedFile($fixture->getPathname(), $type, 'image/png', test: true);

        $this->actingAs($user)->from(route('health.profile.edit'))->post(
            route('health.profile.update'), $this->fields(['avatar' => $file, '_method' => 'PUT']),
        )->assertRedirect(route('health.profile.edit'))->assertSessionHasErrors('avatar');

        $this->assertNull($user->fresh()->avatar);
        $this->assertSame([], Storage::disk('public')->allFiles('avatars'));
    }

    public static function invalidImages(): array
    {
        return [
            ['renamed.png', "<?php echo 'test';"],
            ['sample.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="1" height="1"></svg>'],
            ['sample.pdf', '%PDF-1.3'],
            ['sample.gif', base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7')],
            ['large', ''],
        ];
    }

    public function test_avatar_and_profile_are_cleaned_up_if_database_work_fails(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['avatar' => 'avatars/previous.png']);
        Storage::disk('public')->put($user->avatar, 'previous');
        $this->mock(HealthCalculatorService::class)->shouldReceive('calculate')->once()
            ->andThrow(new RuntimeException('Test calculator error'));

        $this->actingAs($user)->post(route('health.profile.update'), $this->fields([
            '_method' => 'PUT',
            'avatar' => UploadedFile::fake()->createWithContent(
                'valid.png', file_get_contents(base_path('tests/Fixtures/Health/avatar.png')),
            ),
        ]))->assertServerError();

        $this->assertSame('avatars/previous.png', $user->fresh()->avatar);
        $this->assertSame(['avatars/previous.png'], Storage::disk('public')->allFiles('avatars'));
        $this->assertDatabaseCount('health_profiles', 0);
    }

    private function fields(array $overrides = []): array
    {
        return array_replace([
            'height_cm' => '172.0',
            'current_weight_kg' => '75.0',
            'target_weight_kg' => '70.0',
            'birth_date' => '1999-05-10',
            'gender' => 'male',
            'activity_level' => 'moderate',
            'goal' => 'lose',
            'water_goal_ml' => '2500',
        ], $overrides);
    }

    private function metrics(HealthProfile $profile): array
    {
        return [$profile->current_weight_kg, $profile->bmi, $profile->bmr, $profile->tdee, $profile->target_calories];
    }
}
