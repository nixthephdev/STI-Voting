<?php

namespace App\Livewire\Forms;

use App\Models\AuditLog;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Validate;
use Livewire\Form;

class LoginForm extends Form
{
    /** Student ID for students; admins may also use their email. */
    #[Validate('required|string|max:100')]
    public string $login = '';

    #[Validate('required|string')]
    public string $password = '';

    /**
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $field = str_contains($this->login, '@') ? 'email' : 'student_id';
        $credentials = [$field => trim($this->login), 'password' => $this->password];

        if (! Auth::validate($credentials)) {
            RateLimiter::hit($this->throttleKey(), 60);

            throw ValidationException::withMessages(['form.login' => 'Invalid Student ID or password.']);
        }

        $user = Auth::getLastAttempted();

        if (! $user->is_active) {
            throw ValidationException::withMessages(['form.login' => 'Your account has been deactivated. Please contact the election administrator.']);
        }

        RateLimiter::clear($this->throttleKey());
        Auth::login($user);
        $user->forceFill(['last_login_at' => now()])->save();
        AuditLog::record('auth.login', $user);
    }

    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'form.login' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /** 5 attempts per minute per Student ID + IP. */
    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower(trim($this->login)).'|'.request()->ip());
    }
}
