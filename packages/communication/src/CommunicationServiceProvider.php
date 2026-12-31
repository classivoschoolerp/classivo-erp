<?php

namespace Classivo\Communication;

use Classivo\Communication\Communication\AudienceResolver;
use Classivo\Communication\Communication\ChannelManager;
use Classivo\Communication\Communication\TemplateRenderer;
use Classivo\Communication\Console\AnnounceScheduledNotices;
use Classivo\Communication\Console\DispatchScheduledMessages;
use Classivo\Communication\Console\SendBirthdayWishes;
use Classivo\Communication\Console\SendLowAttendanceAlerts;
use Classivo\Communication\Services\CommunicationService;
use Classivo\Communication\Services\DiaryAudienceResolver;
use Classivo\Communication\Services\DiaryNotifier;
use Classivo\Communication\Services\FeedbackNotifier;
use Classivo\Communication\Services\TaskService;
use Classivo\Communication\Services\WorkAllocationNotifier;
use Classivo\Communication\Support\CommunicationPermissions;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\PermissionRegistrar;

class CommunicationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/classivo-communication.php', 'classivo-communication');

        $this->app->singleton(ChannelManager::class);
        $this->app->singleton(TemplateRenderer::class);
        $this->app->singleton(AudienceResolver::class);
        $this->app->singleton(CommunicationService::class);
        $this->app->singleton(DiaryAudienceResolver::class);
        $this->app->singleton(DiaryNotifier::class);
        $this->app->singleton(FeedbackNotifier::class);
        $this->app->singleton(WorkAllocationNotifier::class);
        $this->app->singleton(TaskService::class);
    }

    public function boot(): void
    {
        $this->registerFallbackGates();

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'classivo-communication');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'classivo-communication');

        if ($this->app->runningInConsole()) {
            $this->commands([DispatchScheduledMessages::class, AnnounceScheduledNotices::class, SendBirthdayWishes::class, SendLowAttendanceAlerts::class]);

            $this->publishes([
                __DIR__.'/../config/classivo-communication.php' => config_path('classivo-communication.php'),
            ], 'classivo-communication-config');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/classivo-communication'),
            ], 'classivo-communication-lang');
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('communication:dispatch-scheduled')->everyMinute()->withoutOverlapping();
            $schedule->command('communication:announce-notices')->everyMinute()->withoutOverlapping();
            $schedule->command('communication:birthday-wishes')->dailyAt('08:00');
            $schedule->command('communication:low-attendance')->dailyAt('16:00');
        });
    }

    /**
     * Without spatie/laravel-permission, abilities fall back to an `is_admin`
     * flag on the user. With it, nothing is defined: only granted permissions pass.
     */
    protected function registerFallbackGates(): void
    {
        if (! config('classivo-communication.define_gates', true) || class_exists(PermissionRegistrar::class)) {
            return;
        }

        foreach (CommunicationPermissions::all() as $ability) {
            if (! Gate::has($ability)) {
                Gate::define($ability, fn ($user): bool => (bool) ($user->is_admin ?? false));
            }
        }
    }
}
