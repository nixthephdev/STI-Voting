<?php

namespace App\Providers;

use App\Http\Middleware\EnsureAccountIsUsable;
use App\Models\Candidate;
use App\Models\Partylist;
use App\Models\Position;
use App\Models\User;
use App\Policies\ElectionContentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Position::class, ElectionContentPolicy::class);
        Gate::policy(Candidate::class, ElectionContentPolicy::class);
        Gate::policy(Partylist::class, ElectionContentPolicy::class);

        Gate::define('admin', fn (User $user) => $user->isAdmin());
        Gate::define('student', fn (User $user) => $user->isStudent());

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // Re-run the active / password-change check on every Livewire update request too.
        Livewire::addPersistentMiddleware([EnsureAccountIsUsable::class]);

        if ($this->app->isProduction()) {
            URL::forceHttps();
        }
    }
}
