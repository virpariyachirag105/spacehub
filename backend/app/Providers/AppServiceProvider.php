<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('view-revenue-report', static fn (User $user): bool => $user->isAdmin());
        Gate::define('manage-currency-rates', static fn (User $user): bool => $user->isAdmin());

        RateLimiter::for('api-login', static function (Request $request): Limit {
            $email = strtolower((string) $request->input('email', ''));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('api-writes', static function (Request $request): Limit {
            return Limit::perMinute(30)->by((string) ($request->user()->id ?? $request->ip()));
        });

        RateLimiter::for('api-reads', static function (Request $request): Limit {
            return Limit::perMinute(120)->by((string) ($request->user()->id ?? $request->ip()));
        });
    }
}
