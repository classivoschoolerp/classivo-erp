<?php

namespace Classivo\Transport\Tests\Feature;

use Classivo\Transport\Contracts\ResolvesTransportFare;
use Classivo\Transport\Events\TransportAssigned;
use Classivo\Transport\Exceptions\VehicleCapacityExceededException;
use Classivo\Transport\Models\Route;
use Classivo\Transport\Models\RouteStoppage;
use Classivo\Transport\Models\Stoppage;
use Classivo\Transport\Models\StudentTransport;
use Classivo\Transport\Models\Vehicle;
use Classivo\Transport\Services\TransportAssignmentService;
use Classivo\Transport\Tests\Support\StudentFixture;
use Classivo\Transport\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;

class TransportAssignmentTest extends TestCase
{
    private function student(string $no = 'A-1')
    {
        [$school, $branch] = $this->foundation();

        return StudentFixture::make($school->id, $branch->id, $no);
    }

    /** Route + one stoppage (with a route_stoppages fare) + one vehicle. */
    private function makeRoute(float $stoppageFare = 900, float $defaultFare = 1200, int $capacity = 30): array
    {
        $route = Route::create(['title' => 'Test Route', 'code' => 'RT-TEST', 'default_fare' => $defaultFare, 'status' => true]);
        $stoppage = Stoppage::create(['name' => 'Test Stop', 'status' => true]);
        RouteStoppage::create(['route_id' => $route->id, 'stoppage_id' => $stoppage->id, 'fare' => $stoppageFare, 'sequence' => 1, 'status' => true]);
        $vehicle = Vehicle::create(['vehicle_number' => 'TEST-01', 'type' => 'bus', 'capacity' => $capacity, 'status' => true]);

        return [$route, $stoppage, $vehicle];
    }

    public function test_assigning_creates_row_at_stoppage_fare_and_mirrors_student_columns(): void
    {
        $student = $this->student();
        [$route, $stoppage, $vehicle] = $this->makeRoute(stoppageFare: 950);

        $transport = app(TransportAssignmentService::class)->assign($student, [
            'route_id' => $route->id,
            'stoppage_id' => $stoppage->id,
            'vehicle_id' => $vehicle->id,
        ]);

        $this->assertInstanceOf(StudentTransport::class, $transport);
        $this->assertSame('active', $transport->status);
        $this->assertEquals(950.0, (float) $transport->fare);

        $student->refresh();
        if (! Schema::hasColumn($student->getTable(), 'route_id')) {
            $this->addToAssertionCount(1); // students package keeps no denormalised columns: nothing to mirror

            return;
        }

        $this->assertSame($route->id, $student->route_id);
        $this->assertSame($stoppage->id, $student->pickup_point_id);
        $this->assertSame($vehicle->id, $student->vehicle_id);
    }

    public function test_reassigning_retires_the_previous_active_row_and_reports_it_on_the_event(): void
    {
        $student = $this->student();
        [$route, $stoppage, $vehicle] = $this->makeRoute();
        $service = app(TransportAssignmentService::class);

        $first = $service->assign($student, ['route_id' => $route->id, 'stoppage_id' => $stoppage->id]);

        Event::fake([TransportAssigned::class]);
        $second = $service->assign($student, ['route_id' => $route->id, 'vehicle_id' => $vehicle->id]);

        $this->assertSame('inactive', $first->fresh()->status);
        $this->assertSame('active', $second->fresh()->status);
        $this->assertSame(1, StudentTransport::where('student_id', $student->id)->where('status', 'active')->count());

        Event::assertDispatched(TransportAssigned::class, fn (TransportAssigned $e): bool => $e->assignment->is($second)
            && $e->retiredAssignmentIds === [$first->id]
            && $e->studentId() === $student->id);
    }

    public function test_default_route_fare_applies_when_stoppage_has_none(): void
    {
        $student = $this->student();
        $route = Route::create(['title' => 'Flat Route', 'default_fare' => 777, 'status' => true]);

        $transport = app(TransportAssignmentService::class)->assign($student, ['route_id' => $route->id]);

        $this->assertEquals(777.0, (float) $transport->fare);
    }

    public function test_explicit_fare_overrides_the_resolved_one(): void
    {
        $student = $this->student();
        [$route, $stoppage] = $this->makeRoute(stoppageFare: 900);

        $transport = app(TransportAssignmentService::class)->assign($student, [
            'route_id' => $route->id, 'stoppage_id' => $stoppage->id, 'fare' => 500,
        ]);

        $this->assertEquals(500.0, (float) $transport->fare);
    }

    public function test_full_vehicle_rejects_the_assignment(): void
    {
        $first = $this->student('A-1');
        [$school, $branch] = $this->foundation();
        $second = StudentFixture::make($school->id, $branch->id, 'A-2', 'Alex');
        [$route, , $vehicle] = $this->makeRoute(capacity: 1);
        $service = app(TransportAssignmentService::class);

        $service->assign($first, ['route_id' => $route->id, 'vehicle_id' => $vehicle->id]);

        $this->expectException(VehicleCapacityExceededException::class);
        $service->assign($second, ['route_id' => $route->id, 'vehicle_id' => $vehicle->id]);
    }

    public function test_reassigning_the_same_student_to_a_full_vehicle_is_allowed(): void
    {
        $student = $this->student();
        [$route, , $vehicle] = $this->makeRoute(capacity: 1);
        $service = app(TransportAssignmentService::class);

        $service->assign($student, ['route_id' => $route->id, 'vehicle_id' => $vehicle->id]);
        $again = $service->assign($student, ['route_id' => $route->id, 'vehicle_id' => $vehicle->id]);

        $this->assertSame('active', $again->status);
    }

    public function test_zero_capacity_means_unlimited(): void
    {
        $a = $this->student('A-1');
        [$school, $branch] = $this->foundation();
        $b = StudentFixture::make($school->id, $branch->id, 'A-2', 'Alex');
        [$route, , $vehicle] = $this->makeRoute(capacity: 0);
        $service = app(TransportAssignmentService::class);

        $service->assign($a, ['route_id' => $route->id, 'vehicle_id' => $vehicle->id]);
        $service->assign($b, ['route_id' => $route->id, 'vehicle_id' => $vehicle->id]);

        $this->assertSame(2, $vehicle->occupiedSeats());
    }

    public function test_fare_contract_answers_for_the_fees_package(): void
    {
        $student = $this->student();
        [$route, $stoppage, $vehicle] = $this->makeRoute(stoppageFare: 1111);
        $fares = app(ResolvesTransportFare::class);

        $this->assertNull($fares->monthlyFareForStudent($student->id));
        $this->assertEquals(1111.0, $fares->fareFor($route->id, $stoppage->id));

        app(TransportAssignmentService::class)->assign($student, [
            'route_id' => $route->id, 'stoppage_id' => $stoppage->id, 'vehicle_id' => $vehicle->id,
        ]);

        $this->assertEquals(1111.0, $fares->monthlyFareForStudent($student->id));

        $active = $fares->activeAssignmentForStudent($student->id);
        $this->assertSame('Test Route', $active['route']);
        $this->assertSame('Test Stop', $active['stoppage']);
        $this->assertSame($vehicle->id, $active['vehicle_id']);
    }

    public function test_tenancy_is_auto_stamped_on_create(): void
    {
        [$school, $branch] = $this->foundation();

        $route = Route::create(['title' => 'Stamped', 'status' => true]);

        $this->assertSame($school->id, $route->school_id);
        $this->assertSame($branch->id, $route->branch_id);
    }
}
