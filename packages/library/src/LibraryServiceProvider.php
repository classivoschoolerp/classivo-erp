<?php

namespace Classivo\Library;

use Classivo\Library\Support\LibraryPermissions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\PermissionRegistrar;

class LibraryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/classivo-library.php', 'classivo-library');
    }

    public function boot(): void
    {
        $this->registerFallbackGates();

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'classivo-library');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'classivo-library');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/classivo-library.php' => config_path('classivo-library.php'),
            ], 'classivo-library-config');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/classivo-library'),
            ], 'classivo-library-lang');
        }
    }

    /**
     * Without spatie/laravel-permission, abilities fall back to an `is_admin`
     * flag on the user. With it, nothing is defined: only granted permissions pass.
     */
    protected function registerFallbackGates(): void
    {
        if (! config('classivo-library.define_gates', true) || class_exists(PermissionRegistrar::class)) {
            return;
        }

        foreach (LibraryPermissions::all() as $ability) {
            if (! Gate::has($ability)) {
                Gate::define($ability, fn ($user): bool => (bool) ($user->is_admin ?? false));
            }
        }
    }
}
