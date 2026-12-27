<?php

namespace Classivo\Hostel\Database\Seeders;

use Classivo\Core\Models\Branch;
use Classivo\Core\Models\School;
use Classivo\Core\Tenancy\CurrentContext;
use Classivo\Hostel\Models\Hostel;
use Classivo\Hostel\Models\HostelAllocation;
use Classivo\Hostel\Models\HostelRoom;
use Classivo\Hostel\Models\RoomType;
use Classivo\Hostel\Services\HostelAllocationService;
use Classivo\Hostel\Support\Hostel as HostelSupport;
use Illuminate\Database\Seeder;

/**
 * Idempotent demo data: three room types, a boys and a girls hostel with four rooms
 * each, and (when students exist) a few allocations through the real service so
 * capacity and fee rules apply. Run after the core and students seeders.
 */
class HostelSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->orderBy('id')->first();
        $branch = $school ? Branch::withoutGlobalScopes()->where('school_id', $school->id)->orderBy('id')->first() : null;

        if (! $school || ! $branch) {
            return;
        }

        app(CurrentContext::class)->setSchoolId($school->id)->setBranchId($branch->id);

        $scope = ['school_id' => $school->id, 'branch_id' => $branch->id];

        $types = collect([['Dormitory', 2500], ['Double sharing', 4000], ['Single AC', 7000]])
            ->mapWithKeys(fn ($t) => [$t[0] => RoomType::withoutGlobalScopes()->firstOrCreate($scope + ['name' => $t[0]], ['cost' => $t[1], 'status' => true])]);

        $rooms = collect();

        foreach ([['Sunrise House', 'boys', 'S'], ['Lotus House', 'girls', 'L']] as [$name, $type, $prefix]) {
            $hostel = Hostel::withoutGlobalScopes()->firstOrCreate($scope + ['name' => $name], [
                'type' => $type, 'warden_name' => 'Sample Warden', 'warden_contact' => '9000000099', 'intake_capacity' => 20, 'status' => true,
            ]);

            foreach ([['101', 'Dormitory', 4], ['102', 'Dormitory', 4], ['201', 'Double sharing', 2], ['202', 'Single AC', 1]] as [$no, $typeName, $beds]) {
                $rooms->push(HostelRoom::withoutGlobalScopes()->firstOrCreate(
                    $scope + ['hostel_id' => $hostel->id, 'room_no' => $prefix.'-'.$no],
                    ['room_type_id' => $types[$typeName]->id, 'capacity' => $beds, 'floor' => substr($no, 0, 1), 'status' => true],
                ));
            }
        }

        $students = HostelSupport::studentModel()::query()->orderBy('id')->limit(3)->get();
        $service = app(HostelAllocationService::class);

        foreach ($students as $i => $student) {
            if (HostelAllocation::withoutGlobalScopes()->where('student_id', $student->getKey())->exists()) {
                continue;
            }

            $service->allocate($student, ['room_id' => $rooms[$i % 2 === 0 ? 0 : 4]->id, 'bed_no' => 'B'.($i + 1)]);
        }
    }
}
