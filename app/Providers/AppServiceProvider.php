<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // No additional service bindings required
    }

    public function boot(): void
    {
        // No additional bootstrapping required
    }
}
