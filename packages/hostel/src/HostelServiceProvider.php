<?php

namespace Classivo\Hostel;

use Classivo\Hostel\Support\HostelPermissions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\PermissionRegistrar;

class HostelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/classivo-hostel.php', 'classivo-hostel');
    }

    public function boot(): void
    {
        $this->registerFallbackGates();

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'classivo-hostel');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'classivo-hostel');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/classivo-hostel.php' => config_path('classivo-hostel.php'),
            ], 'classivo-hostel-config');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/classivo-hostel'),
            ], 'classivo-hostel-lang');
        }
    }

    /** Without spatie/laravel-permission, abilities fall back to an `is_admin` flag on the user. */
    protected function registerFallbackGates(): void
    {
        if (! config('classivo-hostel.define_gates', true) || class_exists(PermissionRegistrar::class)) {
            return;
        }

        foreach (HostelPermissions::all() as $ability) {
            if (! Gate::has($ability)) {
                Gate::define($ability, fn ($user): bool => (bool) ($user->is_admin ?? false));
            }
        }
    }
}
