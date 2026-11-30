<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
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
                'email' => 'Email này đã được đăng ký.',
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
                'auth' => "Bạn đã thử đăng nhập quá nhiều lần. Vui lòng thử lại sau {$seconds} giây.",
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
                ? ['account_locked' => 'Vui lòng liên hệ quản trị viên.']
                : ['auth' => 'Email hoặc mật khẩu không đúng.']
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

    public function changePassword(ChangePasswordRequest $request): RedirectResponse
    {
        $request->user()->update(['password' => $request->validated('password')]);
        $request->session()->regenerate(true);

        return redirect()->route('password.change')
            ->with('success', 'Đã cập nhật mật khẩu.');
    }

    private function redirectAfterAuthentication(): RedirectResponse
    {
        // TODO: Khi có dashboard, đặt đích mặc định theo vai trò.
        // user: dashboard, coach: coach.workout-plans.index, admin: admin.dashboard.
        return redirect()->intended(route('home'));
    }
}
