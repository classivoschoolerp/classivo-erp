<?php

namespace Classivo\Hostel\Tests\Feature;

use Classivo\Hostel\Database\Seeders\HostelSeeder;
use Classivo\Hostel\Filament\Pages\HostelOccupancy;
use Classivo\Hostel\Models\Hostel;
use Classivo\Hostel\Models\HostelAllocation;
use Classivo\Hostel\Models\HostelRoom;
use Classivo\Hostel\Services\HostelAllocationService;
use Classivo\Hostel\Support\HostelPermissions;
use Classivo\Hostel\Tests\TestCase;
use Livewire\Livewire;

class ReportTest extends TestCase
{
    public function test_occupancy_figures_and_room_filter(): void
    {
        $this->foundation();
        $this->userWith([HostelPermissions::REPORTS_VIEW]);

        $a = $this->makeRoom(2, ['room_no' => 'A1']);
        $b = $this->makeRoom(4, ['room_no' => 'B1']);
        app(HostelAllocationService::class)->allocate($this->makeStudent(), ['room_id' => $a->id]);

        $page = Livewire::test(HostelOccupancy::class)->assertOk();
        $component = $page->instance();

        $row = $component->hostels()->firstWhere('id', $a->hostel_id);
        $this->assertSame(['total' => 2, 'occupied' => 1, 'available' => 1, 'percent' => 50], array_intersect_key($row, array_flip(['total', 'occupied', 'available', 'percent'])));
        $this->assertSame(['total' => 6, 'occupied' => 1, 'available' => 5], $component->totals());
        $this->assertCount(2, $component->rooms());

        $page->set('hostelId', $b->hostel_id);
        $this->assertSame(['B1'], $page->instance()->rooms()->pluck('room_no')->all());
        $page->assertSee('B1');
    }

    public function test_report_page_is_denied_without_permission_and_translated(): void
    {
        $this->foundation();
        $this->userWith([]);
        $this->assertFalse(HostelOccupancy::canAccess());
        Livewire::test(HostelOccupancy::class)->assertForbidden();

        $this->userWith([HostelPermissions::REPORTS_VIEW]);
        app()->setLocale('hi');
        Livewire::test(HostelOccupancy::class)->assertOk()->assertSee('अधिभोग');
    }

    public function test_seeder_is_idempotent_and_allocates_through_the_service(): void
    {
        $this->foundation();
        $this->makeStudent();
        $this->makeStudent();

        (new HostelSeeder)->run();
        (new HostelSeeder)->run();

        $this->assertSame(2, Hostel::count());
        $this->assertSame(8, HostelRoom::count());
        $this->assertSame(2, HostelAllocation::count());
        $this->assertSame(2, HostelAllocation::where('status', 'active')->count());
    }
}
