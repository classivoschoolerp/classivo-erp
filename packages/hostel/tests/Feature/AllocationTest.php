<?php

namespace Classivo\Hostel\Tests\Feature;

use Classivo\Hostel\Events\HostelAllocationVacated;
use Classivo\Hostel\Events\HostelFeeAssigned;
use Classivo\Hostel\Exceptions\RoomCapacityExceededException;
use Classivo\Hostel\Models\HostelAllocation;
use Classivo\Hostel\Models\RoomType;
use Classivo\Hostel\Services\HostelAllocationService;
use Classivo\Hostel\Tests\TestCase;
use Illuminate\Support\Facades\Event;

class AllocationTest extends TestCase
{
    public function test_allocation_takes_a_bed_and_resolves_the_fee(): void
    {
        $this->foundation();
        Event::fake([HostelFeeAssigned::class, HostelAllocationVacated::class]);

        $type = RoomType::create(['name' => 'Non-AC', 'cost' => 3000]);
        $room = $this->makeRoom(2, ['room_type_id' => $type->id]);
        $student = $this->makeStudent();

        $allocation = app(HostelAllocationService::class)->allocate($student, ['room_id' => $room->id, 'bed_no' => 'A1']);

        $this->assertSame('active', $allocation->status);
        $this->assertSame($room->hostel_id, $allocation->hostel_id);
        $this->assertSame('3000.00', $allocation->fee); // falls back to the room type cost
        $this->assertSame(1, $room->occupiedBeds());
        $this->assertSame(1, $room->availableBeds());
        $this->assertSame(1, $room->hostel->occupiedBeds());

        Event::assertDispatched(HostelFeeAssigned::class, fn ($e) => $e->amount === 3000.0 && $e->studentId === $student->id && $e->roomId === $room->id);
        Event::assertNotDispatched(HostelAllocationVacated::class);
    }

    public function test_room_cost_beats_room_type_cost_and_explicit_fee_beats_both(): void
    {
        $this->foundation();
        $type = RoomType::create(['name' => 'AC', 'cost' => 5000]);
        $room = $this->makeRoom(3, ['room_type_id' => $type->id, 'cost_per_bed' => 4000]);
        $service = app(HostelAllocationService::class);

        $this->assertSame('4000.00', $service->allocate($this->makeStudent(), ['room_id' => $room->id])->fee);
        $this->assertSame('1234.00', $service->allocate($this->makeStudent(), ['room_id' => $room->id, 'fee' => 1234])->fee);
    }

    public function test_zero_fee_dispatches_no_fee_event(): void
    {
        $this->foundation();
        Event::fake([HostelFeeAssigned::class]);

        app(HostelAllocationService::class)->allocate($this->makeStudent(), ['room_id' => $this->makeRoom()->id]);

        Event::assertNotDispatched(HostelFeeAssigned::class);
    }

    public function test_a_full_room_is_refused_and_nothing_is_written(): void
    {
        $this->foundation();
        Event::fake([HostelFeeAssigned::class]);
        $room = $this->makeRoom(1, ['cost_per_bed' => 100]);
        $service = app(HostelAllocationService::class);

        $service->allocate($this->makeStudent(), ['room_id' => $room->id]);

        try {
            $service->allocate($this->makeStudent(), ['room_id' => $room->id]);
            $this->fail('Expected the full room to be refused.');
        } catch (RoomCapacityExceededException $e) {
            $this->assertStringContainsString($room->room_no, $e->getMessage());
        }

        $this->assertSame(1, HostelAllocation::count());
        Event::assertDispatchedTimes(HostelFeeAssigned::class, 1);
    }

    public function test_moving_a_student_vacates_the_old_bed_and_may_reuse_the_same_room(): void
    {
        $this->foundation();
        Event::fake([HostelAllocationVacated::class, HostelFeeAssigned::class]);
        $one = $this->makeRoom(1);
        $two = $this->makeRoom(1);
        $student = $this->makeStudent();
        $service = app(HostelAllocationService::class);

        $first = $service->allocate($student, ['room_id' => $one->id]);
        $second = $service->allocate($student, ['room_id' => $two->id]);

        $this->assertSame('vacated', $first->fresh()->status);
        $this->assertNotNull($first->fresh()->to_date);
        $this->assertSame('active', $second->status);
        $this->assertSame(1, HostelAllocation::where('status', 'active')->count());
        $this->assertSame(0, $one->availableBeds() - 1); // old room is free again
        Event::assertDispatched(HostelAllocationVacated::class, fn ($e) => $e->allocationId === $first->id);

        // Same one-bed room again: the student's own row does not count against capacity.
        $third = $service->allocate($student, ['room_id' => $two->id]);
        $this->assertSame('active', $third->status);
    }

    public function test_vacate_is_idempotent(): void
    {
        $this->foundation();
        Event::fake([HostelAllocationVacated::class]);
        $service = app(HostelAllocationService::class);
        $allocation = $service->allocate($this->makeStudent(), ['room_id' => $this->makeRoom()->id]);

        $service->vacate($allocation, '2026-12-01');
        $service->vacate($allocation->fresh());

        $this->assertSame('vacated', $allocation->fresh()->status);
        $this->assertSame('2026-12-01', $allocation->fresh()->to_date->toDateString());
        Event::assertDispatchedTimes(HostelAllocationVacated::class, 1);
    }
}
