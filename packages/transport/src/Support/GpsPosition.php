<?php

namespace Classivo\Transport\Support;

use Carbon\CarbonInterface;

/**
 * A vendor-neutral vehicle position, as returned by any GpsProvider.
 */
final class GpsPosition
{
    public const ONLINE = 'online';

    public const STALE = 'stale';

    public const OFFLINE = 'offline';

    public function __construct(
        public readonly float $latitude,
        public readonly float $longitude,
        public readonly CarbonInterface $recordedAt,
        public readonly ?float $speedKmph = null,
        public readonly ?float $heading = null,
        public readonly bool $simulated = false,
    ) {}

    /**
     * Last-seen status from the age of the fix: online within
     * transport.gps.online_seconds, stale within transport.gps.offline_minutes,
     * offline after that.
     */
    public function status(?CarbonInterface $now = null): string
    {
        $age = ($now ?? now())->diffInSeconds($this->recordedAt, true);

        if ($age <= (int) config('transport.gps.online_seconds', 120)) {
            return self::ONLINE;
        }

        return $age <= (int) config('transport.gps.offline_minutes', 15) * 60 ? self::STALE : self::OFFLINE;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'lat' => round($this->latitude, 6),
            'lng' => round($this->longitude, 6),
            'speed_kmph' => $this->speedKmph,
            'heading' => $this->heading,
            'recorded_at' => $this->recordedAt->toIso8601String(),
            'status' => $this->status(),
            'simulated' => $this->simulated,
        ];
    }
}
