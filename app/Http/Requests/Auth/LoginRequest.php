<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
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
     * @return array<string, ValidationRule|array<mixed>|string>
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
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (!Auth::attempt(
            $this->only('email', 'password') + ['is_active' => true],
            $this->boolean('remember')
        )) {
            $this->recordFailure();

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        $user = Auth::user();

        if (!$user->role || !in_array(
            $user->role->role_name,
            ['Owner', 'Staff'],
            true
        )) {
            Auth::logout();

            $this->recordFailure();

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        RateLimiter::clear($this->accountThrottleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        // The system is online, so three limits apply:
        // - 5 wrong tries for one email from one device (the usual case),
        // - 20 wrong tries for one email from anywhere (many devices guessing one account),
        // - 30 wrong tries from one device across all emails (guessing many accounts).
        $limits = [
            $this->throttleKey() => 5,
            $this->accountThrottleKey() => 20,
            $this->deviceThrottleKey() => 30,
        ];

        $blocked = collect($limits)
            ->filter(fn (int $max, string $key) => RateLimiter::tooManyAttempts($key, $max))
            ->keys();

        if ($blocked->isEmpty()) {
            return;
        }

        event(new Lockout($this));

        $seconds = $blocked->map(fn (string $key) => RateLimiter::availableIn($key))->max();

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Counts a wrong try against all three limits. The wider limits lock
     * for 15 minutes; the usual one for 1 minute.
     */
    private function recordFailure(): void
    {
        RateLimiter::hit($this->throttleKey());
        RateLimiter::hit($this->accountThrottleKey(), 900);
        RateLimiter::hit($this->deviceThrottleKey(), 900);
    }

    private function accountThrottleKey(): string
    {
        return 'login-account|' . Str::transliterate(Str::lower($this->string('email')));
    }

    private function deviceThrottleKey(): string
    {
        return 'login-device|' . $this->ip();
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')) . '|' . $this->ip());
    }
}
