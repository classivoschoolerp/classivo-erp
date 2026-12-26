<?php

namespace Classivo\FrontOffice\Database\Seeders;

use Classivo\Core\Models\Branch;
use Classivo\Core\Models\School;
use Classivo\Core\Tenancy\CurrentContext;
use Classivo\FrontOffice\Models\AdmissionEnquiry;
use Classivo\FrontOffice\Models\EnquiryReference;
use Classivo\FrontOffice\Models\EnquirySource;
use Classivo\FrontOffice\Models\Invitee;
use Classivo\FrontOffice\Models\InviteeEvent;
use Classivo\FrontOffice\Models\PhoneCallLog;
use Classivo\FrontOffice\Models\VisitPurpose;
use Illuminate\Database\Seeder;

/**
 * Idempotent demo data with generic fictional people: enquiry sources, references and
 * visit purposes, one open enquiry, one call log and a small annual-day guest list.
 *
 * Needs a school and a branch (created by the core package seeder).
 */
class FrontOfficeSeeder extends Seeder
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

        $sources = collect(['Walk-in', 'Website', 'Newspaper ad', 'Social media'])
            ->map(fn (string $n) => EnquirySource::withoutGlobalScopes()->firstOrCreate($scope + ['name' => $n], ['status' => true]));

        $references = collect(['Parent referral', 'Staff referral', 'Alumni'])
            ->map(fn (string $n) => EnquiryReference::withoutGlobalScopes()->firstOrCreate($scope + ['name' => $n], ['status' => true]));

        foreach (['Admission enquiry', 'Meet teacher', 'Fee payment', 'Delivery', 'Interview'] as $name) {
            VisitPurpose::withoutGlobalScopes()->firstOrCreate($scope + ['name' => $name], ['status' => true]);
        }

        AdmissionEnquiry::withoutGlobalScopes()->firstOrCreate(
            $scope + ['name' => 'Demo Parent', 'phone' => '9000000001'],
            [
                'enquiry_date' => now()->toDateString(),
                'next_follow_up_date' => now()->addDays(3)->toDateString(),
                'number_of_children' => 1,
                'source_id' => $sources->first()->id,
                'reference_id' => $references->first()->id,
                'status' => 'active',
                'description' => 'Interested in admission for the next session.',
            ],
        );

        PhoneCallLog::withoutGlobalScopes()->firstOrCreate(
            $scope + ['name' => 'Sample Caller', 'date' => now()->toDateString()],
            ['phone' => '9000000002', 'call_type' => 'incoming', 'duration' => '3 min', 'description' => 'Asked about school timings.'],
        );

        $event = InviteeEvent::withoutGlobalScopes()->firstOrCreate(
            $scope + ['title' => 'Annual Day'],
            ['event_at' => now()->addMonth(), 'venue' => 'School auditorium', 'status' => 'published'],
        );

        foreach ([['Chief Guest Sample', 'chief_guest', 0], ['Parent Sample', 'parent', 1]] as [$name, $category, $guests]) {
            if (! Invitee::withoutGlobalScopes()->where('invitee_event_id', $event->id)->where('name', $name)->exists()) {
                Invitee::withoutGlobalScopes()->create($scope + [
                    'invitee_event_id' => $event->id, 'name' => $name, 'category' => $category, 'guest_count' => $guests,
                ]);
            }
        }
    }
}
