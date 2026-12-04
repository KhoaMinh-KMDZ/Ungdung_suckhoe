<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PostAuthRedirectTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('roles')]
    public function test_login_and_authenticated_guest_pages_share_the_role_destination(string $role, string $target): void
    {
        $user = User::factory()->state(['role' => $role])->create();

        $this->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ])->assertRedirect(route($target))->assertCookie(Auth::guard()->getRecallerName());

        foreach (['login', 'register'] as $guestRoute) {
            $this->get(route($guestRoute))->assertRedirect(route($target));
        }
    }

    public static function roles(): array
    {
        return [
            'user' => [User::ROLE_USER, 'dashboard'],
            'coach' => [User::ROLE_COACH, 'coach.workout-plans.index'],
            'admin' => [User::ROLE_ADMIN, 'admin.dashboard'],
        ];
    }

    #[DataProvider('intendedRoles')]
    public function test_redirects_only_to_intended_routes_the_role_can_open(string $role, string $requested, string $target): void
    {
        $user = User::factory()->state(['role' => $role])->create();
        $query = ['from' => '2026-12-01', 'to' => '2026-12-04'];
        $url = route($requested, $query);
        $this->get($url)->assertRedirect(route('login'))->assertSessionHas('url.intended', $url);

        $this->app['auth']->forgetGuards();
        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect($requested === $target ? $url : route($target))
            ->assertSessionMissing('url.intended');
    }

    public static function intendedRoles(): array
    {
        return [
            [User::ROLE_USER, 'health.weights.index', 'health.weights.index'],
            [User::ROLE_USER, 'admin.dashboard', 'dashboard'],
            [User::ROLE_ADMIN, 'admin.dashboard', 'admin.dashboard'],
            [User::ROLE_ADMIN, 'coach.workout-plans.create', 'admin.dashboard'],
            [User::ROLE_COACH, 'coach.workout-plans.create', 'coach.workout-plans.create'],
            [User::ROLE_USER, 'coach.workout-plans.index', 'dashboard'],
            [User::ROLE_COACH, 'dashboard', 'dashboard'],
        ];
    }

    #[DataProvider('invalidDestinations')]
    public function test_ineligible_intended_urls_are_discarded(string $value): void
    {
        Route::middleware(['web', 'guest'])->get('/__test/guest-only', fn () => 'guest');
        $user = User::factory()->create();
        $intended = str_starts_with($value, '/') && ! str_starts_with($value, '//') ? url($value) : $value;

        $this->withSession(['url.intended' => $intended])
            ->post(route('login.submit'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'))
            ->assertSessionMissing('url.intended');
    }

    public static function invalidDestinations(): array
    {
        return [
            ['/khong-co'],
            ['/login'],
            ['/register'],
            ['/logout'],
            ['/__test/guest-only'],
            ['https://another.example/dashboard'],
            ['//another.example/dashboard'],
        ];
    }

    public function test_registration_keeps_an_authorized_intended_url_and_ignores_role_input(): void
    {
        $url = route('health.weights.index', ['from' => '2026-12-01']);
        $this->get($url)->assertRedirect(route('login'));
        $this->post(route('register.submit'), [
            'name' => 'Thành viên mới',
            'email' => 'new-fittrack-member@gmail.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => User::ROLE_ADMIN,
        ])->assertRedirect($url)->assertSessionMissing('url.intended');
        $this->assertSame(User::ROLE_USER, User::sole()->role);
    }
}
