<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\AccountSessionRevoker;
use Illuminate\Auth\Recaller;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): RedirectResponse
    {
        $user = new User($request->safe()->only(['name', 'email', 'password']));
        $user->role = User::ROLE_USER;
        $user->is_active = true;

        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'email' => __('khoa_auth.register.duplicate_email', [], 'vi'),
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return $this->redirectAfterAuthentication();
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->safe()->only(['email', 'password']);
        $key = 'auth.login:'.hash('sha256', $credentials['email'].'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'auth' => __('khoa_auth.login.throttle', ['seconds' => $seconds], 'vi'),
            ]);
        }

        $locked = false;
        $authenticated = Auth::attemptWhen(
            $credentials,
            function (User $user) use (&$locked): bool {
                $locked = ! $user->is_active;

                return ! $locked;
            },
            $request->boolean('remember'),
        );

        if (! $authenticated) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages($locked
                ? ['account_locked' => __('khoa_auth.login.locked', [], 'vi')]
                : ['auth' => __('khoa_auth.login.failed', [], 'vi')]
            );
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return $this->redirectAfterAuthentication();
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function changePassword(ChangePasswordRequest $request, AccountSessionRevoker $sessions): RedirectResponse
    {
        $current = $request->user();

        [$account, $remember] = $current->getConnection()->transaction(function () use ($request, $sessions, $current): array {
            $account = User::query()->lockForUpdate()->findOrFail($current->getAuthIdentifier());
            abort_unless($account->is_active, 403);

            if (! hash_equals($account->getAuthPassword(), $current->getAuthPassword())) {
                throw ValidationException::withMessages([
                    'current_password' => __('khoa_auth.password.changed_since_validation', [], 'vi'),
                ]);
            }

            $remember = $this->currentDeviceIsRemembered($request, $account);
            $account->password = $request->validated('password');
            $sessions->revoke($account, $request->session()->getId());

            return [$account, $remember];
        }, 3);

        Auth::login($account, $remember);

        return redirect()->route('password.change')
            ->with('success', __('khoa_auth.password.updated', [], 'vi'));
    }

    private function currentDeviceIsRemembered(Request $request, User $account): bool
    {
        $guard = Auth::guard();
        $cookie = $request->cookie($guard->getRecallerName());
        $recaller = is_string($cookie) ? new Recaller($cookie) : null;
        $passwordHash = $account->getAuthPassword();

        return $recaller?->valid()
            && $recaller->id() === (string) $account->getAuthIdentifier()
            && hash_equals((string) $account->getRememberToken(), $recaller->token())
            && (hash_equals($guard->hashPasswordForCookie($passwordHash), $recaller->hash())
                || hash_equals($passwordHash, $recaller->hash()));
    }

    private function redirectAfterAuthentication(): RedirectResponse
    {
        // TODO: Khi có dashboard, đặt đích mặc định theo vai trò.
        // user: dashboard, coach: coach.workout-plans.index, admin: admin.dashboard.
        return redirect()->intended(route('home'));
    }
}
