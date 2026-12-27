<?php

namespace Classivo\Hostel\Services;

use Classivo\Hostel\Events\HostelAllocationVacated;
use Classivo\Hostel\Events\HostelFeeAssigned;
use Classivo\Hostel\Exceptions\RoomCapacityExceededException;
use Classivo\Hostel\Models\HostelAllocation;
use Classivo\Hostel\Models\HostelRoom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Allocates a student to a hostel room and bed in one transaction:
 *
 *  - refuses the allocation when the room has no free bed (the room row is locked while
 *    the count is taken, so two simultaneous allocations cannot both take the last bed),
 *  - vacates any earlier ACTIVE allocation of the student,
 *  - creates the new allocation at the resolved fee (explicit, else the room's cost per
 *    bed, else the room type's cost), and
 *  - dispatches HostelFeeAssigned when the fee is above zero.
 *
 * Fees are never touched here: a fees or accounting listener reacts to the event.
 */
class HostelAllocationService
{
    /**
     * @param  array{room_id:int, hostel_id?:int|null, bed_no?:string|null, from_date?:mixed, to_date?:mixed, fee?:float|string|null, status?:string}  $data
     *
     * @throws RoomCapacityExceededException
     */
    public function allocate(Model $student, array $data): HostelAllocation
    {
        $vacated = [];

        $allocation = DB::transaction(function () use ($student, $data, &$vacated): HostelAllocation {
            $room = HostelRoom::query()->whereKey($data['room_id'])->lockForUpdate()->firstOrFail();

            // Ignore the student's own active row so moving within the same room works.
            if (! $room->hasFreeBed(excludeStudentId: $student->getKey())) {
                throw RoomCapacityExceededException::forRoom($room->room_no, (int) $room->capacity);
            }

            $fee = $data['fee'] ?? null;
            if ($fee === null || $fee === '') {
                $fee = (float) ($room->cost_per_bed ?: $room->roomType?->cost ?: 0);
            }

            // One active allocation per student.
            $vacated = HostelAllocation::query()
                ->where('student_id', $student->getKey())
                ->where('status', 'active')
                ->get();

            foreach ($vacated as $old) {
                $old->update(['status' => 'vacated', 'to_date' => now()->toDateString()]);
            }

            return HostelAllocation::create([
                'school_id' => $student->school_id,
                'branch_id' => $student->branch_id,
                'student_id' => $student->getKey(),
                'hostel_id' => $room->hostel_id,
                'room_id' => $room->id,
                'bed_no' => $data['bed_no'] ?? null,
                'from_date' => $data['from_date'] ?? now()->toDateString(),
                'to_date' => $data['to_date'] ?? null,
                'fee' => (float) $fee,
                'status' => $data['status'] ?? 'active',
            ]);
        });

        foreach ($vacated as $old) {
            $this->announceVacated($old);
        }

        if ((float) $allocation->fee > 0) {
            HostelFeeAssigned::dispatch(
                $allocation->id,
                (int) $allocation->student_id,
                (int) $allocation->hostel_id,
                (int) $allocation->room_id,
                (float) $allocation->fee,
                $allocation->from_date?->toDateString(),
                (int) $allocation->school_id,
                $allocation->branch_id ? (int) $allocation->branch_id : null,
            );
        }

        return $allocation;
    }

    /** End an active allocation. A no-op for one that is already vacated. */
    public function vacate(HostelAllocation $allocation, ?string $toDate = null): HostelAllocation
    {
        if (! $allocation->isActive()) {
            return $allocation;
        }

        $allocation->update(['status' => 'vacated', 'to_date' => $toDate ?? now()->toDateString()]);
        $this->announceVacated($allocation);

        return $allocation;
    }

    private function announceVacated(HostelAllocation $allocation): void
    {
        HostelAllocationVacated::dispatch(
            $allocation->id,
            (int) $allocation->student_id,
            (int) $allocation->hostel_id,
            (int) $allocation->room_id,
            $allocation->to_date?->toDateString() ?? now()->toDateString(),
            (int) $allocation->school_id,
            $allocation->branch_id ? (int) $allocation->branch_id : null,
        );
    }
}
