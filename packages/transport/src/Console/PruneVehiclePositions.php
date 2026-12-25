<?php

namespace Classivo\Transport\Console;

use Classivo\Transport\Models\VehiclePosition;
use Illuminate\Console\Command;

class PruneVehiclePositions extends Command
{
    protected $signature = 'transport:prune-positions {--days= : Keep this many days (default transport.gps.retention_days)}';

    protected $description = 'Delete vehicle GPS positions older than the retention window';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?: config('transport.gps.retention_days', 30));

        $deleted = VehiclePosition::withoutGlobalScopes()->where('recorded_at', '<', now()->subDays($days))->delete();

        $this->info("Deleted {$deleted} position(s) older than {$days} days.");

        return self::SUCCESS;
    }
}
