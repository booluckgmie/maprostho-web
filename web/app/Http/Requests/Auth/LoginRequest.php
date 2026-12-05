<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $account = User::where('email', Str::lower($this->string('email')))->first();

        // Per-account lockout (in addition to the per-IP rate limit): 5 bad passwords => 15 min lock.
        if ($account?->isLocked()) {
            throw ValidationException::withMessages(['email' => 'This account is temporarily locked. Try again later.']);
        }

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            if ($account) {
                $account->increment('failed_login_count');
                if ($account->failed_login_count >= 5) {
                    $account->forceFill(['locked_until' => now()->addMinutes(15), 'failed_login_count' => 0])->save();
                }
            }

            // Same message for unknown e-mail and wrong password (no account enumeration).
            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        // Correct password, but the account may still not be allowed in.
        $user = Auth::user();
        $blocked = match (true) {
            $user->must_reset_password => 'For security you must reset your password before signing in. Use "Forgot password".',
            ! $user->isActive() => 'Your account is not active yet. Membership accounts are approved by the MAP secretariat.',
            default => null,
        };
        if ($blocked) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => $blocked]);
        }

        $user->forceFill([
            'failed_login_count' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => $this->ip(),
        ])->save();

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
