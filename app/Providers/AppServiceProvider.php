<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Gate::define('is-admin', fn (User $user): bool => $user->role === 'admin');
        Gate::define('is-anggota', fn (User $user): bool => $user->role === 'anggota');
    }
}
