<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('admin', fn (User $user) => $user->isAdmin());
        Gate::define('student', fn (User $user) => $user->isStudent());

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        if ($this->app->isProduction()) {
            URL::forceHttps();
        }
    }
}
