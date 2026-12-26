<?php

namespace Classivo\FrontOffice;

use Classivo\FrontOffice\Support\FrontOfficePermissions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\PermissionRegistrar;

class FrontOfficeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/classivo-front-office.php', 'classivo-front-office');
    }

    public function boot(): void
    {
        $this->registerFallbackGates();

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'classivo-front-office');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'classivo-front-office');

        if (config('classivo-front-office.public.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/classivo-front-office.php' => config_path('classivo-front-office.php'),
            ], 'classivo-front-office-config');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/classivo-front-office'),
            ], 'classivo-front-office-lang');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/classivo-front-office'),
            ], 'classivo-front-office-views');
        }
    }

    /** Without spatie/laravel-permission, abilities fall back to an `is_admin` flag on the user. */
    protected function registerFallbackGates(): void
    {
        if (! config('classivo-front-office.define_gates', true) || class_exists(PermissionRegistrar::class)) {
            return;
        }

        foreach (FrontOfficePermissions::all() as $ability) {
            if (! Gate::has($ability)) {
                Gate::define($ability, fn ($user): bool => (bool) ($user->is_admin ?? false));
            }
        }
    }
}
