<?php

namespace Classivo\Hostel\Tests\Feature;

use Classivo\Hostel\Database\Seeders\HostelPermissionSeeder;
use Classivo\Hostel\Events\HostelFeeAssigned;
use Classivo\Hostel\Filament\Resources\HostelAllocations\HostelAllocationResource;
use Classivo\Hostel\Filament\Resources\HostelAllocations\Pages\ManageHostelAllocations;
use Classivo\Hostel\Filament\Resources\HostelRooms\HostelRoomResource;
use Classivo\Hostel\Filament\Resources\HostelRooms\Pages\ManageHostelRooms;
use Classivo\Hostel\Filament\Resources\Hostels\HostelResource;
use Classivo\Hostel\Filament\Resources\Hostels\Pages\ManageHostels;
use Classivo\Hostel\Filament\Resources\RoomTypes\Pages\ManageRoomTypes;
use Classivo\Hostel\Filament\Resources\RoomTypes\RoomTypeResource;
use Classivo\Hostel\Models\Hostel;
use Classivo\Hostel\Models\HostelAllocation;
use Classivo\Hostel\Models\HostelRoom;
use Classivo\Hostel\Models\RoomType;
use Classivo\Hostel\Services\HostelAllocationService;
use Classivo\Hostel\Support\HostelPermissions;
use Classivo\Hostel\Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

class PanelTest extends TestCase
{
    public function test_pages_render_and_show_records(): void
    {
        $this->foundation();
        $this->userWith(HostelPermissions::all());

        $room = $this->makeRoom(2);
        $type = RoomType::create(['name' => 'Dormitory', 'cost' => 100]);
        $allocation = app(HostelAllocationService::class)->allocate($this->makeStudent(), ['room_id' => $room->id]);

        Livewire::test(ManageHostels::class)->assertOk()->assertCanSeeTableRecords([$room->hostel]);
        Livewire::test(ManageRoomTypes::class)->assertOk()->assertCanSeeTableRecords([$type]);
        Livewire::test(ManageHostelRooms::class)->assertOk()->assertCanSeeTableRecords([$room]);
        Livewire::test(ManageHostelAllocations::class)->assertOk()->assertCanSeeTableRecords([$allocation]);
    }

    public function test_modal_create_forms_save_records(): void
    {
        $this->foundation();
        $this->userWith(HostelPermissions::all());

        Livewire::test(ManageHostels::class)->callAction('create', ['name' => 'North House', 'type' => 'girls', 'status' => true])->assertHasNoActionErrors();
        Livewire::test(ManageRoomTypes::class)->callAction('create', ['name' => 'AC', 'cost' => 5000, 'status' => true])->assertHasNoActionErrors();

        $hostel = Hostel::firstOrFail();
        Livewire::test(ManageHostelRooms::class)
            ->callAction('create', ['hostel_id' => $hostel->id, 'room_no' => '101', 'capacity' => 3, 'status' => true])
            ->assertHasNoActionErrors();

        $this->assertSame('girls', $hostel->type);
        $this->assertSame(1, RoomType::count());
        $this->assertSame(3, HostelRoom::firstOrFail()->capacity);
    }

    public function test_allocate_and_vacate_actions(): void
    {
        $this->foundation();
        $this->userWith(['hostel.allocations.view', 'hostel.allocations.create', HostelPermissions::ALLOCATE, HostelPermissions::VACATE]);
        Event::fake([HostelFeeAssigned::class]);

        $room = $this->makeRoom(1, ['cost_per_bed' => 700]);
        $student = $this->makeStudent();

        $page = Livewire::test(ManageHostelAllocations::class)
            ->callAction('allocate', ['student_id' => $student->id, 'hostel_id' => $room->hostel_id, 'room_id' => $room->id, 'bed_no' => 'B1']);

        $allocation = HostelAllocation::firstOrFail();
        $this->assertSame('700.00', $allocation->fee);
        Event::assertDispatched(HostelFeeAssigned::class);

        // The room is now full: a second student is refused with a message, nothing saved.
        $page->callAction('allocate', ['student_id' => $this->makeStudent()->id, 'hostel_id' => $room->hostel_id, 'room_id' => $room->id]);
        $this->assertSame(1, HostelAllocation::count());

        $page->callTableAction('vacate', $allocation);
        $this->assertSame('vacated', $allocation->fresh()->status);
    }

    public function test_actions_are_hidden_without_their_permission(): void
    {
        $this->foundation();
        $this->userWith(['hostel.allocations.view']);

        $allocation = app(HostelAllocationService::class)->allocate($this->makeStudent(), ['room_id' => $this->makeRoom()->id]);

        Livewire::test(ManageHostelAllocations::class)
            ->assertActionHidden('allocate')
            ->assertTableActionHidden('vacate', $allocation);
    }

    public function test_deny_by_default_and_no_plain_create_for_allocations(): void
    {
        $this->foundation();
        $this->userWith([]);

        foreach ([HostelResource::class, RoomTypeResource::class, HostelRoomResource::class, HostelAllocationResource::class] as $resource) {
            $this->assertFalse($resource::canViewAny(), $resource);
            $this->assertFalse($resource::canCreate(), $resource);
        }

        Livewire::test(ManageHostels::class)->assertForbidden();

        $this->userWith(HostelPermissions::all());
        $this->assertFalse(HostelAllocationResource::canCreate()); // only via the Allocate action
        $this->assertTrue(HostelResource::canCreate());
    }

    public function test_permission_seeder_grants_roles(): void
    {
        config(['classivo-hostel.grant_to_roles' => ['warden']]);
        Role::create(['name' => 'warden', 'guard_name' => 'web']);

        (new HostelPermissionSeeder)->run();

        $role = Role::findByName('warden');
        $this->assertTrue($role->hasPermissionTo('hostel.allocate'));
        $this->assertCount(count(HostelPermissions::all()), $role->permissions);
    }

    public function test_hostel_image_rejects_svg_and_html(): void
    {
        Storage::fake(config('classivo-hostel.disk'));
        $this->foundation();
        $this->userWith(HostelPermissions::all());

        foreach (['x.svg' => '<svg onload="alert(1)"/>', 'x.html' => '<script>alert(1)</script>'] as $name => $body) {
            Livewire::test(ManageHostels::class)
                ->callAction('create', ['name' => 'North House', 'type' => 'girls', 'status' => true,
                    'image_path' => UploadedFile::fake()->createWithContent($name, $body)])
                ->assertHasActionErrors(['image_path']);
        }
        $this->assertSame(0, Hostel::count());

        Livewire::test(ManageHostels::class)
            ->callAction('create', ['name' => 'North House', 'type' => 'girls', 'status' => true,
                'image_path' => UploadedFile::fake()->image('front.jpg')])
            ->assertHasNoActionErrors();
        $this->assertSame(1, Hostel::count());
    }
}
