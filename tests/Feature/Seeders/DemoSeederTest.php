<?php

namespace Tests\Feature\Seeders;

use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\HealthProfileSeeder;
use Database\Seeders\UserSeeder;
use Database\Seeders\WeightLogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-01 09:00', 'Asia/Ho_Chi_Minh'));
    }

    public function test_demo_matches_sql_accounts_profiles_and_local_weight_dates(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 6);
        $this->assertDatabaseCount('health_profiles', 3);
        $this->assertDatabaseCount('weight_logs', 9);

        $sampleAccounts = [
            1 => ['Quản Trị Viên', 'admin@healthapp.test', 'admin', true],
            2 => ['HLV Nguyễn Hoàng', 'coach1@healthapp.test', 'coach', true],
            3 => ['HLV Trần Lan', 'coach2@healthapp.test', 'coach', true],
            4 => ['Lê Văn An', 'an@healthapp.test', 'user', true],
            5 => ['Phạm Thị Bình', 'binh@healthapp.test', 'user', true],
            6 => ['Võ Minh Chi', 'chi@healthapp.test', 'user', false],
        ];

        foreach ($sampleAccounts as $id => $expected) {
            $user = User::findOrFail($id);

            $this->assertSame($expected, [$user->name, $user->email, $user->role, $user->is_active]);
            $this->assertTrue(Hash::check('password', $user->password));
        }

        $expectedMetrics = [
            4 => ['75.0', '25.4', '1695.0', '2627.3', '2127.3'],
            5 => ['52.0', '20.3', '1239.0', '1703.6', '2003.6'],
            6 => ['58.0', '21.3', '1295.3', '2007.7', '2007.7'],
        ];

        $this->assertMetrics($expectedMetrics);

        $an = User::findOrFail(4)->weightLogs()->latest('log_date')->get();
        $binh = User::findOrFail(5)->weightLogs()->latest('log_date')->get();

        $this->assertSame([
            '2026-12-01', '2026-11-30', '2026-11-29', '2026-11-28',
            '2026-11-27', '2026-11-26', '2026-11-25',
        ], $an->map(fn ($log) => $log->getRawOriginal('log_date'))->all());
        $this->assertSame(['75.0', '75.2', '75.4', '75.6', '75.8', '76.0', '76.2'], $an->pluck('weight_kg')->all());
        $this->assertSame(['2026-12-01', '2026-11-24'], $binh->map(fn ($log) => $log->getRawOriginal('log_date'))->all());
        $this->assertSame(['52.0', '51.6'], $binh->pluck('weight_kg')->all());
        $this->assertSame(0, User::findOrFail(6)->weightLogs()->count());

        // Seeder nhật ký gọi recordWeight và chạy đồng bộ qua service thật.
        $this->seed(WeightLogSeeder::class);
        $this->assertDatabaseCount('weight_logs', 9);
        $this->assertMetrics($expectedMetrics);
    }

    public function test_seeded_admin_can_sign_in_but_chi_is_locked(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->from(route('login'))->post(route('login.submit'), [
            'email' => 'chi@healthapp.test', 'password' => 'password',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('account_locked');
        $this->assertGuest();

        $this->app['auth']->forgetGuards();
        $this->post(route('login.submit'), [
            'email' => 'admin@healthapp.test', 'password' => 'password',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs(User::findOrFail(1));
        $this->get(route('admin.dashboard'))->assertOk()->assertViewHas('stats', [
            'total_users' => 3,
            'total_coaches' => 2,
            'total_workout_logs' => null,
        ]);
    }

    #[DataProvider('guardedSeeders')]
    public function test_seeder_refuses_production(string $seeder): void
    {
        $this->app->instance('env', 'production');

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('chỉ được chạy ở local hoặc testing');
            $this->artisan('db:seed', ['--class' => $seeder, '--force' => true])->run();
        } finally {
            $this->app->instance('env', 'testing');
        }
    }

    #[DataProvider('guardedSeeders')]
    public function test_seeder_refuses_sql_demo_database_before_connecting(string $seeder): void
    {
        $default = DB::getDefaultConnection();

        config([
            'database.default' => 'seed-guard-check',
            'database.connections.seed-guard-check' => ['driver' => 'sqlite', 'database' => 'health_fitness_db'],
        ]);

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('health_fitness_db dùng dữ liệu từ file SQL demo');
            $this->seed($seeder);
        } finally {
            DB::setDefaultConnection($default);
        }
    }

    public static function guardedSeeders(): array
    {
        return [[DatabaseSeeder::class], [UserSeeder::class], [HealthProfileSeeder::class], [WeightLogSeeder::class]];
    }

    public function test_existing_account_at_a_reserved_id_is_not_overwritten(): void
    {
        User::factory()->create(['id' => 3, 'email' => 'existing@healthapp.test']);

        try {
            $this->seed(DatabaseSeeder::class);
            $this->fail('Expected seeding to refuse a conflicting demo ID.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('ID 3', $exception->getMessage());
        }

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['id' => 3, 'email' => 'existing@healthapp.test']);
        $this->assertDatabaseCount('health_profiles', 0);
    }

    private function assertMetrics(array $expected): void
    {
        foreach ($expected as $id => $metrics) {
            $profile = User::findOrFail($id)->healthProfile()->sole();

            $this->assertSame($metrics, [
                $profile->current_weight_kg, $profile->bmi, $profile->bmr, $profile->tdee, $profile->target_calories,
            ]);
        }
    }
}
