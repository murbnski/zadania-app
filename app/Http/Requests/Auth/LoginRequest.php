<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const MAX_ATTEMPTS = 5;

    /**
     * Failed attempts a minute from one address, for all accounts together. Higher, because
     * people in one office often share an address.
     */
    private const MAX_ATTEMPTS_PER_IP = 30;

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            // The database ignores some invisible characters, so "email" alone would let one
            // account be tried under many spellings, each with its own limit.
            'email' => ['required', 'string', 'email:filter'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited($this->throttleKey(), self::MAX_ATTEMPTS);
        $this->ensureIsNotRateLimited($this->ipThrottleKey(), self::MAX_ATTEMPTS_PER_IP);

        $isInactive = false;

        // The callback runs only after the password has been verified.
        $loggedIn = Auth::attemptWhen(
            $this->safe()->only(['email', 'password']),
            function (User $user) use (&$isInactive): bool {
                $isInactive = ! $user->is_active;

                return $user->is_active;
            },
        );

        if (! $loggedIn) {
            RateLimiter::hit($this->throttleKey());
            RateLimiter::hit($this->ipThrottleKey());

            throw ValidationException::withMessages([
                'email' => __($isInactive ? 'auth.inactive' : 'auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(string $key, int $maxAttempts): void
    {
        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }
    }

    private function ipThrottleKey(): string
    {
        return 'login-ip:'.$this->ip();
    }

    private function throttleKey(): string
    {
        return 'login:'.Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
