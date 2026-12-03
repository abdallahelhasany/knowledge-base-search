<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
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
        // Search analytics across the whole knowledge base are admin-only.
        Gate::define('view-analytics', fn (User $user) => $user->isAdmin());
        Gate::define('reindex', fn (User $user) => $user->isAdmin());
    }
}
