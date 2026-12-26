<?php

namespace Classivo\FrontOffice\Tests\Feature;

use Classivo\FrontOffice\Filament\Resources\AdmissionEnquiries\Pages\ListAdmissionEnquiries;
use Classivo\FrontOffice\Filament\Resources\AdmissionEnquiries\Widgets\AdmissionEnquiryStats;
use Classivo\FrontOffice\Filament\Resources\InviteeEvents\Pages\EditInviteeEvent;
use Classivo\FrontOffice\Filament\Resources\InviteeEvents\RelationManagers\InviteesRelationManager;
use Classivo\FrontOffice\Models\AdmissionEnquiry;
use Classivo\FrontOffice\Models\GatePass;
use Classivo\FrontOffice\Models\Invitee;
use Classivo\FrontOffice\Models\InviteeEvent;
use Classivo\FrontOffice\Models\Visitor;
use Classivo\FrontOffice\Services\InviteeImportService;
use Classivo\FrontOffice\Support\FrontOfficePermissions;
use Classivo\FrontOffice\Tests\TestCase;
use Classivo\Students\Models\Guardian;
use Livewire\Livewire;

class ExtrasTest extends TestCase
{
    public function test_bulk_add_from_guardians_skips_duplicates_and_missing_sources(): void
    {
        $this->foundation();
        $event = InviteeEvent::create(['title' => 'Annual Day']);
        Guardian::create(['name' => 'Guardian One', 'phone' => '9000000031', 'email' => 'g1@example.com']);
        Guardian::create(['name' => 'Guardian Two']);

        $service = app(InviteeImportService::class);

        // Alumni and staff packages are not installed here: only guardians are offered.
        $this->assertSame(['guardian'], $service->availableSources());
        $this->assertSame(['added' => 0, 'skipped' => 0], $service->addFromSource($event, 'alumni'));

        $this->assertSame(['added' => 2, 'skipped' => 0], $service->addFromSource($event, 'guardian'));
        $this->assertSame(['added' => 0, 'skipped' => 2], $service->addFromSource($event, 'guardian'));

        $one = Invitee::where('name', 'Guardian One')->firstOrFail();
        $this->assertSame('parent', $one->category);
        $this->assertSame('guardian', $one->source);
        $this->assertSame('9000000031', $one->phone);
        $this->assertNotEmpty($one->token);
    }

    public function test_configured_alumni_class_is_used_when_present(): void
    {
        $this->foundation();
        config(['classivo-front-office.invitee_sources.alumni' => Guardian::class]);
        $event = InviteeEvent::create(['title' => 'Reunion']);
        Guardian::create(['name' => 'Old Student']);

        $this->assertContains('alumni', app(InviteeImportService::class)->availableSources());
        $this->assertSame(1, app(InviteeImportService::class)->addFromSource($event, 'alumni')['added']);
        $this->assertSame('alumni', Invitee::firstOrFail()->category);
    }

    public function test_bulk_add_action_needs_its_permission(): void
    {
        $this->foundation();
        $event = InviteeEvent::create(['title' => 'Annual Day']);
        Guardian::create(['name' => 'Guardian One']);

        $this->userWith(['front_office.invitee_events.view']);
        Livewire::test(InviteesRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditInviteeEvent::class])
            ->assertTableActionHidden('bulk_add');

        $this->userWith([FrontOfficePermissions::INVITEES_BULK_ADD, 'front_office.invitee_events.view']);
        Livewire::test(InviteesRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditInviteeEvent::class])
            ->callTableAction('bulk_add', data: ['source' => 'guardian']);

        $this->assertSame(1, Invitee::count());
    }

    public function test_pdf_prints_need_login_and_permission(): void
    {
        $this->foundation();
        $visitor = Visitor::create(['name' => 'Guest']);
        $pass = GatePass::create(['student_id' => $this->makeStudent()->id, 'date' => now()->toDateString()]);

        $this->getJson(route('classivo-front-office.print.visitor', $visitor))->assertUnauthorized();

        $this->userWith([]);
        $this->get(route('classivo-front-office.print.visitor', $visitor))->assertForbidden();
        $this->get(route('classivo-front-office.print.gate_pass', $pass))->assertForbidden();

        $this->userWith([FrontOfficePermissions::VISITOR_PRINT, FrontOfficePermissions::GATE_PASS_PRINT]);
        $this->get(route('classivo-front-office.print.visitor', $visitor))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('classivo-front-office.print.gate_pass', $pass))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_print_views_render_translated_text(): void
    {
        $this->foundation();
        app()->setLocale('hi');
        $visitor = Visitor::create(['name' => 'Guest']);

        $html = view('classivo-front-office::pdf.visitor-pass', ['visitor' => $visitor, 'school' => 'Demo'])->render();
        $this->assertStringContainsString('आगंतुक पास', $html);
    }

    public function test_stats_widget_counts_and_is_permission_gated(): void
    {
        $this->foundation();
        $today = now()->toDateString();
        AdmissionEnquiry::create(['name' => 'A', 'phone' => '1', 'enquiry_date' => $today, 'next_follow_up_date' => now()->subDay()->toDateString()]);
        AdmissionEnquiry::create(['name' => 'B', 'phone' => '2', 'enquiry_date' => $today, 'status' => 'won', 'converted_student_id' => 1]);

        $this->assertSame(['total' => 2, 'active' => 1, 'overdue' => 1, 'won' => 1, 'converted' => 1], AdmissionEnquiryStats::figures());

        $this->userWith(['front_office.enquiries.view']);
        $this->assertFalse(AdmissionEnquiryStats::canView());

        $this->userWith(['front_office.enquiries.view', FrontOfficePermissions::ENQUIRY_STATS]);
        $this->assertTrue(AdmissionEnquiryStats::canView());
        Livewire::test(ListAdmissionEnquiries::class)->assertOk()->assertSeeLivewire(AdmissionEnquiryStats::class);
    }
}
