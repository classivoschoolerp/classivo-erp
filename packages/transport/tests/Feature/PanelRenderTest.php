<?php

namespace Classivo\Transport\Tests\Feature;

use Classivo\Transport\Database\Seeders\TransportDemoSeeder;
use Classivo\Transport\Filament\Pages\AssignStudentTransport;
use Classivo\Transport\Filament\Pages\AssignVehicleToRoute;
use Classivo\Transport\Filament\Pages\TransportReports;
use Classivo\Transport\Filament\Resources\Drivers\Pages\CreateDriver;
use Classivo\Transport\Filament\Resources\Drivers\Pages\EditDriver;
use Classivo\Transport\Filament\Resources\Drivers\Pages\ListDrivers;
use Classivo\Transport\Filament\Resources\Routes\Pages\CreateRoute;
use Classivo\Transport\Filament\Resources\Routes\Pages\EditRoute;
use Classivo\Transport\Filament\Resources\Routes\Pages\ListRoutes;
use Classivo\Transport\Filament\Resources\Stoppages\Pages\CreateStoppage;
use Classivo\Transport\Filament\Resources\Stoppages\Pages\EditStoppage;
use Classivo\Transport\Filament\Resources\Stoppages\Pages\ListStoppages;
use Classivo\Transport\Filament\Resources\Vehicles\Pages\CreateVehicle;
use Classivo\Transport\Filament\Resources\Vehicles\Pages\EditVehicle;
use Classivo\Transport\Filament\Resources\Vehicles\Pages\ListVehicles;
use Classivo\Transport\Models\Driver;
use Classivo\Transport\Models\Route;
use Classivo\Transport\Models\Stoppage;
use Classivo\Transport\Models\StudentTransport;
use Classivo\Transport\Models\Vehicle;
use Classivo\Transport\Services\TransportAssignmentService;
use Classivo\Transport\Tests\Support\StudentFixture;
use Classivo\Transport\Tests\TestCase;
use Livewire\Livewire;

class PanelRenderTest extends TestCase
{
    public function test_list_create_and_edit_pages_render_for_a_fully_permitted_user(): void
    {
        $this->foundation();
        $this->signIn('*');
        $this->seed(TransportDemoSeeder::class);

        $route = Route::first();
        $stop = Stoppage::first();
        $vehicle = Vehicle::first();
        $driver = Driver::first();

        Livewire::test(ListRoutes::class)->assertOk()->assertCanSeeTableRecords([$route]);
        Livewire::test(CreateRoute::class)->assertOk();
        Livewire::test(EditRoute::class, ['record' => $route->getRouteKey()])->assertOk();

        Livewire::test(ListStoppages::class)->assertOk()->assertCanSeeTableRecords([$stop]);
        Livewire::test(CreateStoppage::class)->assertOk();
        Livewire::test(EditStoppage::class, ['record' => $stop->getRouteKey()])->assertOk();

        Livewire::test(ListVehicles::class)->assertOk()->assertCanSeeTableRecords([$vehicle]);
        Livewire::test(CreateVehicle::class)->assertOk();
        Livewire::test(EditVehicle::class, ['record' => $vehicle->getRouteKey()])->assertOk();

        Livewire::test(ListDrivers::class)->assertOk()->assertCanSeeTableRecords([$driver]);
        Livewire::test(CreateDriver::class)->assertOk();
        Livewire::test(EditDriver::class, ['record' => $driver->getRouteKey()])->assertOk();
    }

    public function test_the_three_pages_render_and_show_data(): void
    {
        [$school, $branch] = $this->foundation();
        $this->signIn('*');
        $this->seed(TransportDemoSeeder::class);

        $student = StudentFixture::make($school->id, $branch->id, 'A-1', 'Riley');
        app(TransportAssignmentService::class)->assign($student, ['route_id' => Route::first()->id, 'stoppage_id' => Stoppage::first()->id, 'vehicle_id' => Vehicle::first()->id]);

        Livewire::test(AssignStudentTransport::class)->assertOk()->assertSee('North City Loop');
        Livewire::test(AssignVehicleToRoute::class)->assertOk()->assertSee('BUS-2201');
        Livewire::test(TransportReports::class)->assertOk()->assertSee('BUS-2201')->assertSee('Sample Driver');
    }

    public function test_assign_page_assigns_a_student(): void
    {
        [$school, $branch] = $this->foundation();
        $this->signIn('*');
        $this->seed(TransportDemoSeeder::class);
        $student = StudentFixture::make($school->id, $branch->id, 'A-2', 'Casey');

        Livewire::test(AssignStudentTransport::class)
            ->fillForm(['student_id' => $student->id, 'route_id' => Route::first()->id, 'status' => 'active'])
            ->call('assign')
            ->assertNotified();

        $this->assertSame(1, StudentTransport::where('student_id', $student->id)->count());
    }

    public function test_users_without_permission_cannot_open_pages_or_resources(): void
    {
        $this->foundation();
        $this->signIn([]);

        Livewire::test(ListRoutes::class)->assertForbidden();
        Livewire::test(CreateVehicle::class)->assertForbidden();
        Livewire::test(AssignStudentTransport::class)->assertForbidden();
        Livewire::test(AssignVehicleToRoute::class)->assertForbidden();
        Livewire::test(TransportReports::class)->assertForbidden();
    }

    public function test_view_only_user_cannot_create_or_delete(): void
    {
        $this->foundation();
        $this->signIn(['transport.routes.view']);
        $route = Route::create(['title' => 'R', 'status' => true]);

        Livewire::test(ListRoutes::class)->assertOk()
            ->assertTableActionHidden('delete', $route)
            ->assertTableActionHidden('edit', $route);
        Livewire::test(CreateRoute::class)->assertForbidden();
        Livewire::test(EditRoute::class, ['record' => $route->getRouteKey()])->assertForbidden();
    }

    public function test_pages_render_in_hindi(): void
    {
        $this->foundation();
        $this->signIn('*');
        app()->setLocale('hi');

        Livewire::test(TransportReports::class)->assertOk()->assertSee(__('transport::transport.views.vehicle_wise'));
        Livewire::test(AssignVehicleToRoute::class)->assertOk()->assertSee(__('transport::transport.views.route_vehicle_mapping'));
    }
}
