<?php

namespace Classivo\Transport\Database\Seeders;

use Classivo\Core\Models\Branch;
use Classivo\Core\Models\School;
use Classivo\Core\Tenancy\CurrentContext;
use Classivo\Transport\Models\Driver;
use Classivo\Transport\Models\Route;
use Classivo\Transport\Models\RouteStoppage;
use Classivo\Transport\Models\RouteVehicle;
use Classivo\Transport\Models\Stoppage;
use Classivo\Transport\Models\Vehicle;
use Illuminate\Database\Seeder;

/**
 * Idempotent demo data with generic fake values: one route, three stoppages with
 * per-stoppage fares, one driver and one bus (insurance due soon, so the
 * document-expiry alert has something to show). Needs a school and branch from
 * the core seeder; does nothing without them. Student assignment is left to the
 * students/demo seeders so this package stays independent of them.
 */
class TransportDemoSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->orderBy('id')->first();

        if (! $school) {
            return;
        }

        $branch = Branch::query()->where('school_id', $school->id)->orderByDesc('is_default')->orderBy('id')->first();

        if (! $branch) {
            return;
        }

        app(CurrentContext::class)->setSchoolId($school->id)->setBranchId($branch->id);

        $ctx = ['school_id' => $school->id, 'branch_id' => $branch->id];

        $route = Route::updateOrCreate(
            $ctx + ['code' => 'RT-01'],
            ['title' => 'North City Loop', 'start_point' => 'City Center', 'end_point' => 'Campus',
                'distance_km' => 12.5, 'default_fare' => 1200, 'status' => true],
        );

        $stops = [
            ['Green Park', 4, 40.7128, -74.0060, '07:30', '15:30', 1000, 1],
            ['Lake View', 8, 40.7306, -73.9866, '07:45', '15:15', 1400, 2],
            ['Campus Gate', 0, 40.7484, -73.9857, '08:00', '15:00', 1500, 3],
        ];

        foreach ($stops as [$name, $distance, $lat, $lng, $pickup, $drop, $fare, $sequence]) {
            $stop = Stoppage::updateOrCreate(
                $ctx + ['name' => $name],
                ['distance_from_school' => $distance, 'latitude' => $lat, 'longitude' => $lng, 'status' => true],
            );

            RouteStoppage::updateOrCreate(
                ['route_id' => $route->id, 'stoppage_id' => $stop->id],
                $ctx + ['pickup_time' => $pickup, 'drop_time' => $drop, 'fare' => $fare, 'sequence' => $sequence, 'status' => true],
            );
        }

        $driver = Driver::updateOrCreate(
            $ctx + ['license_number' => 'DL-DEMO-001'],
            ['name' => 'Sample Driver', 'phone' => '5550100', 'license_expiry' => now()->addYear()->toDateString(),
                'joining_date' => now()->subYears(3)->toDateString(), 'status' => true],
        );

        $vehicle = Vehicle::updateOrCreate(
            $ctx + ['vehicle_number' => 'BUS-2201'],
            ['driver_id' => $driver->id, 'model' => 'Sample Starbus', 'made_year' => 2021, 'type' => 'bus',
                'capacity' => 40, 'registration_number' => 'REG-2201',
                'insurance_expiry' => now()->addDays(20)->toDateString(),
                'pollution_expiry' => now()->addMonths(6)->toDateString(),
                'fitness_expiry' => now()->addMonths(9)->toDateString(), 'status' => true],
        );

        RouteVehicle::updateOrCreate(
            ['route_id' => $route->id, 'vehicle_id' => $vehicle->id],
            $ctx + ['driver_id' => $driver->id, 'shift' => 'both', 'status' => true],
        );
    }
}
