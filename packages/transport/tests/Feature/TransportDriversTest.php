<?php

namespace Classivo\Transport\Tests\Feature;

use Classivo\Transport\Models\Driver;
use Classivo\Transport\Models\Route;
use Classivo\Transport\Models\RouteVehicle;
use Classivo\Transport\Models\Vehicle;
use Classivo\Transport\Support\TransportDrivers;
use Classivo\Transport\Tests\TestCase;

class TransportDriversTest extends TestCase
{
    private function fleet(): array
    {
        $this->foundation();
        $own = Driver::create(['name' => 'Vehicle Driver', 'status' => true]);
        $route = Route::create(['title' => 'R1', 'status' => true]);
        $vehicle = Vehicle::create(['vehicle_number' => 'V-1', 'driver_id' => $own->id, 'capacity' => 10, 'status' => true]);

        return [$route, $vehicle, $own];
    }

    public function test_vehicles_own_driver_is_used_without_a_mapping(): void
    {
        [$route, $vehicle, $own] = $this->fleet();

        $driver = TransportDrivers::forVehicleOnRoute($route->id, $vehicle);

        $this->assertTrue($driver->is($own));
        $this->assertSame(TransportDrivers::SOURCE_VEHICLE, TransportDrivers::sourceFor($route->id, $vehicle));
    }

    public function test_per_route_driver_beats_the_vehicles_own(): void
    {
        [$route, $vehicle] = $this->fleet();
        $routeDriver = Driver::create(['name' => 'Route Driver', 'status' => true]);
        RouteVehicle::create(['route_id' => $route->id, 'vehicle_id' => $vehicle->id, 'driver_id' => $routeDriver->id, 'shift' => 'morning', 'status' => true]);

        $driver = TransportDrivers::forVehicleOnRoute($route->id, $vehicle->fresh());

        $this->assertTrue($driver->is($routeDriver));
        $this->assertSame(TransportDrivers::SOURCE_ROUTE_VEHICLE, TransportDrivers::sourceFor($route->id, $vehicle->fresh()));
    }

    public function test_a_mapping_without_a_driver_does_not_blank_the_vehicles_own(): void
    {
        [$route, $vehicle, $own] = $this->fleet();
        RouteVehicle::create(['route_id' => $route->id, 'vehicle_id' => $vehicle->id, 'driver_id' => null, 'shift' => 'both', 'status' => true]);

        $driver = TransportDrivers::forVehicleOnRoute($route->id, $vehicle->fresh());

        $this->assertTrue($driver->is($own));
    }

    public function test_for_route_lists_each_vehicle_once_with_its_driver(): void
    {
        [$route, $vehicle] = $this->fleet();
        $routeDriver = Driver::create(['name' => 'Route Driver', 'status' => true]);
        RouteVehicle::create(['route_id' => $route->id, 'vehicle_id' => $vehicle->id, 'driver_id' => $routeDriver->id, 'shift' => 'both', 'status' => true]);

        $rows = TransportDrivers::forRoute($route->fresh());

        $this->assertCount(1, $rows);
        $this->assertSame('Route Driver', $rows[0]['driver']->name);
    }
}
