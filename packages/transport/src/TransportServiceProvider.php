<?php

namespace Classivo\Transport;

use Classivo\Transport\Console\PruneVehiclePositions;
use Classivo\Transport\Contracts\GpsProvider;
use Classivo\Transport\Contracts\ResolvesGuardianChildren;
use Classivo\Transport\Contracts\ResolvesTransportFare;
use Classivo\Transport\Services\DatabaseGpsProvider;
use Classivo\Transport\Services\SimulatedGpsProvider;
use Classivo\Transport\Services\StudentsGuardianChildResolver;
use Classivo\Transport\Services\TransportAssignmentService;
use Classivo\Transport\Services\TransportFareLookup;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class TransportServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/transport.php', 'transport');

        $this->app->bind(ResolvesTransportFare::class, TransportFareLookup::class);
        $this->app->bind(TransportAssignmentService::class, fn ($app) => new TransportAssignmentService($app->make(ResolvesTransportFare::class)));

        $this->app->bind(GpsProvider::class, function ($app) {
            $provider = (string) config('transport.gps.provider', 'database');

            return match ($provider) {
                'database' => $app->make(DatabaseGpsProvider::class),
                'simulated' => $app->make(SimulatedGpsProvider::class),
                default => $app->make($provider),
            };
        });

        $this->app->bindIf(ResolvesGuardianChildren::class, StudentsGuardianChildResolver::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'transport');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'transport');

        $this->publishes([__DIR__.'/../config/transport.php' => config_path('transport.php')], 'transport-config');
        $this->publishes([__DIR__.'/../lang' => lang_path('vendor/transport')], 'transport-lang');

        RateLimiter::for('transport-gps', function (Request $request): array {
            $perMinute = max(1, (int) config('transport.gps.throttle_per_minute', 60));
            $token = (string) ($request->bearerToken() ?? $request->header('X-Device-Token', ''));

            return [
                Limit::perMinute($perMinute)->by('gps-token:'.sha1($token)),
                // Stops one client from guessing tokens at speed.
                Limit::perMinute($perMinute * 2)->by('gps-ip:'.$request->ip()),
            ];
        });

        Route::middleware(['api', 'throttle:transport-gps'])
            ->prefix((string) config('transport.gps.route_prefix', 'api/transport'))
            ->group(__DIR__.'/../routes/api.php');

        if ($this->app->runningInConsole()) {
            $this->commands([PruneVehiclePositions::class]);
        }
    }
}
