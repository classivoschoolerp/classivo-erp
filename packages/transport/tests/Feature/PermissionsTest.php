<?php

namespace Classivo\Transport\Tests\Feature;

use Classivo\Transport\Database\Seeders\TransportPermissionSeeder;
use Classivo\Transport\Filament\Pages\AssignStudentTransport;
use Classivo\Transport\Filament\Pages\AssignVehicleToRoute;
use Classivo\Transport\Filament\Pages\TransportReports;
use Classivo\Transport\Filament\Resources\Drivers\DriverResource;
use Classivo\Transport\Filament\Resources\Drivers\Pages\EditDriver;
use Classivo\Transport\Filament\Resources\Routes\RouteResource;
use Classivo\Transport\Filament\Resources\Stoppages\StoppageResource;
use Classivo\Transport\Filament\Resources\Vehicles\VehicleResource;
use Classivo\Transport\Models\Driver;
use Classivo\Transport\Models\Route;
use Classivo\Transport\Support\TransportPermissions as P;
use Classivo\Transport\Tests\TestCase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionsTest extends TestCase
{
    public function test_guests_and_users_without_permissions_are_denied_everywhere(): void
    {
        $this->foundation();

        foreach ([RouteResource::class, StoppageResource::class, VehicleResource::class, DriverResource::class] as $resource) {
            $this->assertFalse($resource::canViewAny(), 'guest '.$resource);
        }
        $this->assertFalse(TransportReports::canAccess());

        $this->signIn([]);

        foreach ([RouteResource::class, StoppageResource::class, VehicleResource::class, DriverResource::class] as $resource) {
            $this->assertFalse($resource::canViewAny());
            $this->assertFalse($resource::canCreate());
            $this->assertFalse($resource::canDeleteAny());
            $this->assertFalse($resource::canRestoreAny());
            $this->assertFalse($resource::canForceDeleteAny());
        }
        foreach ([AssignStudentTransport::class, AssignVehicleToRoute::class, TransportReports::class] as $page) {
            $this->assertFalse($page::canAccess());
        }
    }

    public function test_each_ability_maps_to_its_own_permission(): void
    {
        [$school] = $this->foundation();
        $route = Route::create(['title' => 'R', 'status' => true]);

        $this->signIn([P::for('routes', 'view'), P::for('routes', 'update')]);

        $this->assertTrue(RouteResource::canViewAny());
        $this->assertTrue(RouteResource::canEdit($route));
        $this->assertFalse(RouteResource::canCreate());
        $this->assertFalse(RouteResource::canDelete($route));
        $this->assertFalse(VehicleResource::canViewAny(), 'no cross-resource leakage');
    }

    public function test_page_permissions_are_independent(): void
    {
        $this->foundation();
        $this->signIn([P::REPORTS]);

        $this->assertTrue(TransportReports::canAccess());
        $this->assertFalse(AssignStudentTransport::canAccess());
        $this->assertFalse(AssignVehicleToRoute::canAccess());
    }

    public function test_seeder_creates_all_permissions_and_grants_the_admin_role(): void
    {
        $this->seed(TransportPermissionSeeder::class);

        $this->assertSame(count(P::all()), Permission::whereIn('name', P::all())->count());
        $this->assertSame(count(P::all()), Role::findByName('admin', 'web')->permissions()->count());
    }

    public function test_create_and_edit_urls_are_forbidden_without_the_permission(): void
    {
        $this->foundation();
        $driver = Driver::create(['name' => 'Driver One', 'status' => true]);
        $route = Route::create(['title' => 'R', 'status' => true]);

        $this->signIn([P::for('drivers', 'view'), P::for('routes', 'view')]);

        $this->get(DriverResource::getUrl('create'))->assertForbidden();
        $this->get(DriverResource::getUrl('edit', ['record' => $driver]))->assertForbidden();
        $this->get(RouteResource::getUrl('create'))->assertForbidden();
        $this->get(RouteResource::getUrl('edit', ['record' => $route]))->assertForbidden();

        // Holding update but not delete: the edit page opens, its Delete header action is hidden.
        $this->signIn([P::for('drivers', 'view'), P::for('drivers', 'update')]);
        $this->get(DriverResource::getUrl('edit', ['record' => $driver]))->assertOk();
        Livewire::test(EditDriver::class, ['record' => $driver->getRouteKey()])
            ->assertActionHidden('delete');

        foreach (['vehicles' => VehicleResource::class, 'routes' => RouteResource::class, 'stoppages' => StoppageResource::class] as $key => $resource) {
            $this->signIn([P::for($key, 'view')]);
            $this->get($resource::getUrl('create'))->assertForbidden();
        }
    }
}
