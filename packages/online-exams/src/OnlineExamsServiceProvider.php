<?php

namespace Classivo\OnlineExams;

use Classivo\OnlineExams\Console\AutoSubmitExpiredAttempts;
use Classivo\OnlineExams\Contracts\AttemptGate;
use Classivo\OnlineExams\Support\AllowAllAttemptGate;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class OnlineExamsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/classivo-online-exams.php', 'classivo-online-exams');
        $this->app->singletonIf(AttemptGate::class, AllowAllAttemptGate::class);
    }

    public function boot(): void
    {
        $this->app->booted(fn () => $this->registerDefaultGates());

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'classivo-online-exams');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'classivo-online-exams');

        $this->commands([AutoSubmitExpiredAttempts::class]);

        // Students who close the browser mid-exam are still submitted when their time is up.
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            if (config('classivo-online-exams.schedule_auto_submit', true)) {
                $schedule->command('online-exams:auto-submit')->everyMinute()->withoutOverlapping();
            }
        });

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/classivo-online-exams.php' => config_path('classivo-online-exams.php'),
            ], 'classivo-online-exams-config');
            $this->publishes([
                __DIR__.'/../lang' => lang_path('vendor/classivo-online-exams'),
            ], 'classivo-online-exams-lang');
            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/classivo-online-exams'),
            ], 'classivo-online-exams-views');
        }
    }

    /**
     * Deny by default: for every configured ability the host app has not defined, check the
     * spatie/laravel-permission permission of the same name. Guests and users without that
     * API are denied.
     */
    protected function registerDefaultGates(): void
    {
        foreach ((array) config('classivo-online-exams.abilities', []) as $ability) {
            if (Gate::has($ability)) {
                continue;
            }

            Gate::define($ability, function ($user = null) use ($ability): bool {
                if ($user === null || ! method_exists($user, 'hasPermissionTo')) {
                    return false;
                }

                try {
                    return (bool) $user->hasPermissionTo($ability);
                } catch (\Throwable) {
                    return false;
                }
            });
        }
    }
}
