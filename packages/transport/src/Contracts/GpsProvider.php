<?php

namespace Classivo\Transport\Contracts;

use Classivo\Transport\Models\Vehicle;
use Classivo\Transport\Support\GpsPosition;

/**
 * Vendor-neutral source of vehicle positions. The live map and the parent
 * "Where is my bus" view only ever talk to this contract, so a telematics
 * vendor can be plugged in by binding another implementation (or setting
 * config transport.gps.provider to a class name).
 *
 * Built in: DatabaseGpsProvider (positions pushed to the ingest endpoint) and
 * SimulatedGpsProvider (demo data).
 */
interface GpsProvider
{
    /** The most recent known position, or null when the vehicle has never reported. */
    public function latest(Vehicle $vehicle): ?GpsPosition;
}
