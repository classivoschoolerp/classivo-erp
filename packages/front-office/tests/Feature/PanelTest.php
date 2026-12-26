<?php

namespace Classivo\FrontOffice\Tests\Feature;

use Classivo\FrontOffice\Events\OnlineAdmissionFeePaid;
use Classivo\FrontOffice\Events\VisitorWaiting;
use Classivo\FrontOffice\Filament\Resources\AdmissionEnquiries\Pages\CreateAdmissionEnquiry;
use Classivo\FrontOffice\Filament\Resources\AdmissionEnquiries\Pages\EditAdmissionEnquiry;
use Classivo\FrontOffice\Filament\Resources\AdmissionEnquiries\Pages\ListAdmissionEnquiries;
use Classivo\FrontOffice\Filament\Resources\AdmissionEnquiries\RelationManagers\FollowupsRelationManager;
use Classivo\FrontOffice\Filament\Resources\ContactEnquiries\Pages\ManageContactEnquiries;
use Classivo\FrontOffice\Filament\Resources\EnquiryReferences\Pages\ManageEnquiryReferences;
use Classivo\FrontOffice\Filament\Resources\EnquirySources\Pages\ManageEnquirySources;
use Classivo\FrontOffice\Filament\Resources\GatePasses\Pages\ManageGatePasses;
use Classivo\FrontOffice\Filament\Resources\InviteeEvents\Pages\EditInviteeEvent;
use Classivo\FrontOffice\Filament\Resources\InviteeEvents\Pages\ListInviteeEvents;
use Classivo\FrontOffice\Filament\Resources\InviteeEvents\RelationManagers\InviteesRelationManager;
use Classivo\FrontOffice\Filament\Resources\OnlineAdmissions\Pages\ManageOnlineAdmissions;
use Classivo\FrontOffice\Filament\Resources\PhoneCallLogs\Pages\ManagePhoneCallLogs;
use Classivo\FrontOffice\Filament\Resources\PostalRecords\Pages\ManagePostalDispatches;
use Classivo\FrontOffice\Filament\Resources\PostalRecords\Pages\ManagePostalReceives;
use Classivo\FrontOffice\Filament\Resources\Visitors\Pages\ManageVisitors;
use Classivo\FrontOffice\Filament\Resources\VisitPurposes\Pages\ManageVisitPurposes;
use Classivo\FrontOffice\Models\AdmissionEnquiry;
use Classivo\FrontOffice\Models\ContactEnquiry;
use Classivo\FrontOffice\Models\EnquirySource;
use Classivo\FrontOffice\Models\GatePass;
use Classivo\FrontOffice\Models\Invitee;
use Classivo\FrontOffice\Models\InviteeEvent;
use Classivo\FrontOffice\Models\OnlineAdmission;
use Classivo\FrontOffice\Models\PostalRecord;
use Classivo\FrontOffice\Models\Visitor;
use Classivo\FrontOffice\Support\FrontOfficePermissions;
use Classivo\FrontOffice\Tests\TestCase;
use Classivo\Students\Models\Student;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

class PanelTest extends TestCase
{
    public function test_all_list_pages_render_and_tables_show_records(): void
    {
        $this->foundation();
        $this->userWith(FrontOfficePermissions::all());
        $student = $this->makeStudent();

        $enquiry = AdmissionEnquiry::create(['name' => 'Sample Parent', 'phone' => '9000000010', 'enquiry_date' => now()->toDateString()]);
        $source = EnquirySource::create(['name' => 'Walk-in']);
        $visitor = Visitor::create(['name' => 'Guest']);
        $pass = GatePass::create(['student_id' => $student->id, 'date' => now()->toDateString()]);
        $event = InviteeEvent::create(['title' => 'Annual Day']);
        $application = OnlineAdmission::create(['first_name' => 'Asha']);
        $dispatch = PostalRecord::create(['type' => 'dispatch', 'title' => 'Circular', 'date' => now()->toDateString()]);
        $receive = PostalRecord::create(['type' => 'receive', 'title' => 'Parcel', 'date' => now()->toDateString()]);
        $contact = ContactEnquiry::create(['name' => 'Someone', 'message' => 'Hi']);

        Livewire::test(ListAdmissionEnquiries::class)->assertOk()->assertCanSeeTableRecords([$enquiry]);
        Livewire::test(ManageEnquirySources::class)->assertOk()->assertCanSeeTableRecords([$source]);
        Livewire::test(ManageEnquiryReferences::class)->assertOk();
        Livewire::test(ManageVisitPurposes::class)->assertOk();
        Livewire::test(ManageVisitors::class)->assertOk()->assertCanSeeTableRecords([$visitor]);
        Livewire::test(ManageGatePasses::class)->assertOk()->assertCanSeeTableRecords([$pass]);
        Livewire::test(ManagePhoneCallLogs::class)->assertOk();
        Livewire::test(ManagePostalDispatches::class)->assertOk()->assertCanSeeTableRecords([$dispatch])->assertCanNotSeeTableRecords([$receive]);
        Livewire::test(ManagePostalReceives::class)->assertOk()->assertCanSeeTableRecords([$receive])->assertCanNotSeeTableRecords([$dispatch]);
        Livewire::test(ListInviteeEvents::class)->assertOk()->assertCanSeeTableRecords([$event]);
        Livewire::test(ManageOnlineAdmissions::class)->assertOk()->assertCanSeeTableRecords([$application]);
        Livewire::test(ManageContactEnquiries::class)->assertOk()->assertCanSeeTableRecords([$contact]);
        Livewire::test(EditAdmissionEnquiry::class, ['record' => $enquiry->getRouteKey()])->assertOk();
        Livewire::test(EditInviteeEvent::class, ['record' => $event->getRouteKey()])->assertOk();
    }

    public function test_enquiry_can_be_created_and_followups_logged(): void
    {
        $this->foundation();
        $this->userWith(FrontOfficePermissions::all());

        Livewire::test(CreateAdmissionEnquiry::class)
            ->fillForm(['name' => 'New Parent', 'phone' => '9000000020', 'enquiry_date' => now()->toDateString(), 'status' => 'active'])
            ->call('create')
            ->assertHasNoFormErrors();

        $enquiry = AdmissionEnquiry::where('name', 'New Parent')->firstOrFail();

        Livewire::test(FollowupsRelationManager::class, ['ownerRecord' => $enquiry, 'pageClass' => EditAdmissionEnquiry::class])
            ->assertOk()
            ->callTableAction('create', data: ['follow_up_date' => now()->toDateString(), 'next_follow_up_date' => now()->addDays(2)->toDateString(), 'response' => 'Will visit'])
            ->assertHasNoTableActionErrors();

        $this->assertSame(1, $enquiry->followups()->count());
        $this->assertSame(now()->addDays(2)->toDateString(), $enquiry->fresh()->next_follow_up_date->toDateString());
    }

    public function test_visitor_actions(): void
    {
        $this->foundation();
        $this->userWith([FrontOfficePermissions::VISITOR_CHECK_OUT, FrontOfficePermissions::VISITOR_NOTIFY, 'front_office.visitors.view']);
        Event::fake([VisitorWaiting::class]);

        $student = $this->makeStudent();
        $visitor = Visitor::create(['name' => 'Guest', 'in_time' => '09:00', 'meeting_with_type' => 'student', 'meeting_with_id' => $student->id]);

        Livewire::test(ManageVisitors::class)
            ->callTableAction('notify', $visitor, ['note' => 'Please come'])
            ->callTableAction('check_out', $visitor);

        Event::assertDispatched(VisitorWaiting::class);
        $this->assertTrue($visitor->fresh()->isCheckedOut());
    }

    public function test_gate_pass_actions(): void
    {
        $this->foundation();
        $this->userWith([FrontOfficePermissions::GATE_PASS_PROCESS, 'front_office.gate_passes.view']);
        $student = $this->makeStudent();
        $pass = GatePass::create(['student_id' => $student->id, 'date' => now()->toDateString()]);

        Livewire::test(ManageGatePasses::class)
            ->callTableAction('generate', $pass)
            ->callTableAction('return', $pass);

        $this->assertSame('returned', $pass->fresh()->status);
    }

    public function test_online_admission_actions(): void
    {
        $this->foundation();
        $class = $this->makeClass();
        $this->userWith([
            'front_office.online_admissions.view', FrontOfficePermissions::ADMISSION_REVIEW,
            FrontOfficePermissions::ADMISSION_MARK_PAID, FrontOfficePermissions::ADMISSION_CONVERT,
        ]);
        Event::fake([OnlineAdmissionFeePaid::class]);

        $application = OnlineAdmission::create(['first_name' => 'Asha', 'class_id' => $class->id, 'application_fee' => 100]);

        Livewire::test(ManageOnlineAdmissions::class)
            ->callTableAction('review', $application, ['status' => 'approved'])
            ->callTableAction('mark_paid', $application, ['reference' => 'R-1'])
            ->callTableAction('convert', $application);

        $application->refresh();
        Event::assertDispatched(OnlineAdmissionFeePaid::class);
        $this->assertSame('enrolled', $application->status);
        $this->assertNotNull($application->converted_student_id);
        $this->assertSame(1, Student::count());
    }

    public function test_rejection_needs_a_reason(): void
    {
        $this->foundation();
        $this->userWith(['front_office.online_admissions.view', FrontOfficePermissions::ADMISSION_REVIEW]);
        $application = OnlineAdmission::create(['first_name' => 'Asha']);

        Livewire::test(ManageOnlineAdmissions::class)
            ->callTableAction('review', $application, ['status' => 'rejected'])
            ->assertHasTableActionErrors(['rejected_reason' => 'required']);

        Livewire::test(ManageOnlineAdmissions::class)
            ->callTableAction('review', $application, ['status' => 'rejected', 'rejected_reason' => 'No seats']);

        $this->assertSame('rejected', $application->fresh()->status);
        $this->assertSame('No seats', $application->fresh()->rejected_reason);
    }

    public function test_invitee_actions(): void
    {
        $this->foundation();
        $this->userWith(FrontOfficePermissions::all());
        $event = InviteeEvent::create(['title' => 'Annual Day']);

        $component = Livewire::test(InviteesRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditInviteeEvent::class])
            ->callTableAction('create', data: ['name' => 'Guest', 'category' => 'parent', 'guest_count' => 1]);

        $invitee = Invitee::firstOrFail();
        $component->callTableAction('check_in', $invitee);

        $this->assertTrue($invitee->fresh()->isCheckedIn());
    }

    public function test_modal_create_forms_save_records(): void
    {
        $this->foundation();
        $this->userWith(FrontOfficePermissions::all());
        $student = $this->makeStudent();
        $today = now()->toDateString();

        Livewire::test(ManageVisitors::class)->callAction('create', ['name' => 'Guest', 'meeting_with_type' => 'other', 'num_persons' => 1, 'date' => $today])->assertHasNoActionErrors();
        Livewire::test(ManageGatePasses::class)->callAction('create', ['student_id' => $student->id, 'date' => $today])->assertHasNoActionErrors();
        Livewire::test(ManagePhoneCallLogs::class)->callAction('create', ['name' => 'Caller', 'date' => $today, 'call_type' => 'incoming'])->assertHasNoActionErrors();
        Livewire::test(ManagePostalDispatches::class)->callAction('create', ['title' => 'Circular', 'date' => $today])->assertHasNoActionErrors();
        Livewire::test(ManageEnquirySources::class)->callAction('create', ['name' => 'Walk-in'])->assertHasNoActionErrors();
        Livewire::test(ManageOnlineAdmissions::class)->callAction('create', ['first_name' => 'Asha', 'status' => 'pending'])->assertHasNoActionErrors();

        $this->assertSame(1, Visitor::count());
        $this->assertSame(1, GatePass::count());
        $this->assertSame('dispatch', PostalRecord::firstOrFail()->type);
        $this->assertSame(1, OnlineAdmission::count());
    }

    public function test_contact_enquiry_status_actions(): void
    {
        $this->foundation();
        $this->userWith(FrontOfficePermissions::all());
        $contact = ContactEnquiry::create(['name' => 'Someone', 'message' => 'Hi']);

        Livewire::test(ManageContactEnquiries::class)->callTableAction('mark_replied', $contact);

        $this->assertSame('replied', $contact->fresh()->status);
    }
}
