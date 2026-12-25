<?php

namespace Classivo\Transport\Support;

/**
 * TransportLiveSimulator: a DEMO live-tracking feed, ported from the Classivo app.
 *
 * Real vehicle GPS is a hardware/telematics integration; this class fakes a plausible
 * moving position by interpolating along the assigned route's stoppages using the
 * current wall-clock time, so successive calls return a slightly advanced position.
 * Purely arithmetic (no DB, no state) — deterministic from its inputs + the clock, and
 * therefore unit-testable. The payload is clearly labelled `simulated: true`.
 */
class TransportLiveSimulator
{
    /** Seconds to traverse the whole looped route once (a 30-minute demo loop). */
    private const CYCLE_SECONDS = 1800.0;

    /** Constant demo cruising speed. */
    private const SPEED_KMPH = 24.0;

    private const EARTH_RADIUS_KM = 6371.0;

    /**
     * Distance (km) inside which the bus counts as having REACHED a stop.
     *
     * The same tolerance decides `next_stop` below, so the two answers can
     * never contradict each other: a stop the bus is within this of is behind
     * it (`passed`) and is not offered as the one coming up.
     */
    private const REACHED_KM = 0.001;

    /**
     * @param  array<int, array{name: string, lat: float, lng: float}>  $stops  ordered boarding points (need ≥2 to move)
     * @param  float|null  $clock  unix seconds (fractional); defaults to now (microsecond precision so it always advances)
     * @return array<string, mixed>
     */
    public static function simulate(array $stops, ?float $clock = null): array
    {
        $stops = array_values($stops);
        $clock ??= microtime(true);

        // Fewer than two located stops — nothing to interpolate; sit at the known point.
        if (count($stops) < 2) {
            $only = $stops[0] ?? ['name' => 'Depot', 'lat' => 0.0, 'lng' => 0.0];

            return [
                'tracking_available' => true,
                'simulated' => true,
                'lat' => round((float) $only['lat'], 6),
                'lng' => round((float) $only['lng'], 6),
                'heading' => 0.0,
                'speed_kmph' => 0.0,
                'updated_at' => now()->toIso8601String(),
                'eta_minutes' => 0,
                'next_stop' => $only['name'],
                'stops' => array_map(fn ($s): array => [
                    'name' => $s['name'],
                    'lat' => round((float) $s['lat'], 6),
                    'lng' => round((float) $s['lng'], 6),
                    'eta' => 0,
                    // Nothing to travel: the bus is standing ON its one stop,
                    // which is "reached" by the same rule as the loop below.
                    'passed' => true,
                ], $stops),
            ];
        }

        // Close the loop (…→ last → first) so the bus keeps circulating.
        $path = $stops;
        $path[] = $stops[0];

        // Segment lengths (km) + cumulative distance at each real stop.
        $segments = [];
        $cumAtStop = [0.0];
        $total = 0.0;

        for ($i = 0; $i < count($path) - 1; $i++) {
            $len = self::haversine($path[$i], $path[$i + 1]);
            $segments[] = ['from' => $path[$i], 'to' => $path[$i + 1], 'len' => $len, 'start' => $total];
            $total += $len;
            $cumAtStop[] = $total; // cumAtStop[k] = distance from path-start to stops[k] (last entry = loop back to start)
        }

        if ($total <= 0.0) {
            $total = 1.0; // degenerate (all stops coincident) — avoid division by zero
        }

        // Distance travelled so far this loop.
        $fraction = fmod($clock, self::CYCLE_SECONDS) / self::CYCLE_SECONDS;
        $distance = $fraction * $total;

        // Locate the active segment + local progress.
        $active = $segments[count($segments) - 1];
        $localT = 1.0;

        foreach ($segments as $seg) {
            if ($seg['len'] <= 0.0) {
                continue;
            }

            if ($distance <= $seg['start'] + $seg['len']) {
                $active = $seg;
                $localT = ($distance - $seg['start']) / $seg['len'];
                break;
            }
        }

        $lat = $active['from']['lat'] + ($active['to']['lat'] - $active['from']['lat']) * $localT;
        $lng = $active['from']['lng'] + ($active['to']['lng'] - $active['from']['lng']) * $localT;

        // Per-stop ETA: forward distance from the current position to each real stop
        // (wrapping around the loop), converted to minutes at the demo speed.
        $stopEtas = [];
        $nextStopName = $stops[0]['name'];
        $nextStopEta = null;

        foreach ($stops as $k => $stop) {
            $toStop = $cumAtStop[$k] - $distance;

            // Whether the bus is already at or beyond this stop on THIS loop —
            // decided before the wrap below, which is what turns a stop behind
            // the bus into "comes round again". The app greys the dot out; the
            // flag has to come from here because only the simulator knows how
            // far along the loop it put the bus.
            $passed = $toStop <= self::REACHED_KM;

            if ($toStop < 0) {
                $toStop += $total; // already passed — comes round again next loop
            }

            $eta = (int) round($toStop / self::SPEED_KMPH * 60);
            $stopEtas[] = [
                'name' => $stop['name'],
                'lat' => round((float) $stop['lat'], 6),
                'lng' => round((float) $stop['lng'], 6),
                'eta' => $eta,
                'passed' => $passed,
            ];

            if ($toStop > self::REACHED_KM && ($nextStopEta === null || $toStop < $nextStopEta['dist'])) {
                $nextStopEta = ['name' => $stop['name'], 'dist' => $toStop, 'eta' => $eta];
            }
        }

        if ($nextStopEta !== null) {
            $nextStopName = $nextStopEta['name'];
        }

        return [
            'tracking_available' => true,
            'simulated' => true,
            'lat' => round($lat, 6),
            'lng' => round($lng, 6),
            'heading' => round(self::bearing($active['from'], $active['to']), 1),
            'speed_kmph' => self::SPEED_KMPH,
            'updated_at' => now()->toIso8601String(),
            'eta_minutes' => $nextStopEta['eta'] ?? 0,
            'next_stop' => $nextStopName,
            'stops' => $stopEtas,
        ];
    }

    /**
     * @param  array{lat: float, lng: float}  $a
     * @param  array{lat: float, lng: float}  $b
     */
    private static function haversine(array $a, array $b): float
    {
        $lat1 = deg2rad((float) $a['lat']);
        $lat2 = deg2rad((float) $b['lat']);
        $dLat = $lat2 - $lat1;
        $dLng = deg2rad((float) $b['lng'] - (float) $a['lng']);

        $h = sin($dLat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dLng / 2) ** 2;

        return 2 * self::EARTH_RADIUS_KM * asin(min(1.0, sqrt($h)));
    }

    /**
     * Initial compass bearing (degrees, 0–360) from point a to point b.
     *
     * @param  array{lat: float, lng: float}  $a
     * @param  array{lat: float, lng: float}  $b
     */
    private static function bearing(array $a, array $b): float
    {
        $lat1 = deg2rad((float) $a['lat']);
        $lat2 = deg2rad((float) $b['lat']);
        $dLng = deg2rad((float) $b['lng'] - (float) $a['lng']);

        $y = sin($dLng) * cos($lat2);
        $x = cos($lat1) * sin($lat2) - sin($lat1) * cos($lat2) * cos($dLng);

        return fmod(rad2deg(atan2($y, $x)) + 360.0, 360.0);
    }
}
