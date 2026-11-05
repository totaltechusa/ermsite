<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            \App\Repositories\ApiRegistrationRepositoryInterface::class,
            \App\Repositories\ApiRegistrationRepository::class
        );
        $this->app->bind(
            \App\Repositories\UserInterface::class,
            \App\Repositories\UserRepository::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        config([
            'sanctum.stateful' => array_values(array_unique([
                ...config('sanctum.stateful', []),
                Sanctum::$currentRequestHostPlaceholder,
            ])),
        ]);
    }
}
