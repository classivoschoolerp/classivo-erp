<?php

namespace Classivo\FrontOffice\Tests\Feature;

use Classivo\Core\Models\School;
use Classivo\Core\Models\SchoolClass;
use Classivo\Core\Tenancy\CurrentContext;
use Classivo\FrontOffice\Filament\Resources\AdmissionEnquiries\Pages\CreateAdmissionEnquiry;
use Classivo\FrontOffice\Filament\Resources\PostalRecords\Pages\ManagePostalReceives;
use Classivo\FrontOffice\Filament\Resources\Visitors\Pages\ManageVisitors;
use Classivo\FrontOffice\Models\AdmissionEnquiry;
use Classivo\FrontOffice\Models\GatePass;
use Classivo\FrontOffice\Models\Invitee;
use Classivo\FrontOffice\Models\InviteeEvent;
use Classivo\FrontOffice\Models\OnlineAdmission;
use Classivo\FrontOffice\Models\PostalRecord;
use Classivo\FrontOffice\Models\Visitor;
use Classivo\FrontOffice\Support\AdmissionAccess;
use Classivo\FrontOffice\Support\FrontOfficePermissions;
use Classivo\FrontOffice\Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

class SecurityHardeningTest extends TestCase
{
    private function otherSchool(): School
    {
        return School::create(['name' => 'Second School', 'code' => 'SEC', 'status' => true]);
    }

    // ---- Print routes: tenant filter before lookup -------------------------------------

    public function test_print_routes_do_not_open_another_schools_records(): void
    {
        $this->foundation();
        $other = $this->otherSchool();
        $this->userWith([FrontOfficePermissions::VISITOR_PRINT, FrontOfficePermissions::GATE_PASS_PRINT]);

        $own = Visitor::create(['name' => 'Own Guest']);
        $foreign = Visitor::create(['name' => 'Foreign Guest', 'school_id' => $other->id]);
        $foreignPass = GatePass::create(['student_id' => $this->makeStudent()->id, 'date' => now()->toDateString(), 'school_id' => $other->id]);

        // A real request starts with the scopes off until ResolveTenantContext runs.
        app(CurrentContext::class)->markResolved(false);

        $this->get(route('classivo-front-office.print.visitor', $own->id))->assertOk();
        $this->get(route('classivo-front-office.print.visitor', $foreign->id))->assertNotFound();
        $this->get(route('classivo-front-office.print.gate_pass', $foreignPass->id))->assertNotFound();
    }

    // ---- Public admission status -------------------------------------------------------

    public function test_status_lookup_needs_a_second_factor_and_hides_details_otherwise(): void
    {
        $this->foundation();
        $application = OnlineAdmission::create([
            'first_name' => 'Secret', 'last_name' => 'Child', 'date_of_birth' => '2018-04-05',
            'guardian_phone' => '+91 90000 00033', 'status' => 'rejected', 'rejected_reason' => 'Private reason',
        ]);

        // Number alone: generic not found, nothing leaked.
        $this->post('/admission/status', ['application_no' => $application->application_no])
            ->assertOk()->assertDontSee('Secret Child')->assertDontSee('Private reason')->assertSee('No application found');
        $this->get('/admission/status?application_no='.$application->application_no)
            ->assertOk()->assertDontSee('Secret Child');

        // Wrong second factor: same generic answer.
        $this->post('/admission/status', ['application_no' => $application->application_no, 'verifier' => '2019-01-01'])
            ->assertOk()->assertDontSee('Secret Child')->assertSee('No application found');

        // Date of birth or mobile works.
        $this->post('/admission/status', ['application_no' => $application->application_no, 'verifier' => '2018-04-05'])
            ->assertOk()->assertSee('Secret Child')->assertSee('Private reason');

        $this->flushSession();
        $this->post('/admission/status', ['application_no' => $application->application_no, 'verifier' => '9000000033'])
            ->assertOk()->assertSee('Secret Child');
    }

    public function test_status_lookup_is_throttled(): void
    {
        $this->foundation();

        $statuses = [];
        for ($i = 0; $i < 12; $i++) {
            $statuses[] = $this->post('/admission/status', ['application_no' => 'OA-0000-'.$i, 'verifier' => 'x'])->status();
        }

        $this->assertContains(429, $statuses);
    }

    public function test_applicant_sees_own_application_right_after_submitting(): void
    {
        $this->foundation();

        $this->followingRedirects()
            ->post('/admission', ['first_name' => 'Asha', 'last_name' => 'Verma', 'terms' => '1'])
            ->assertOk()->assertSee('Asha Verma');

        $application = OnlineAdmission::firstOrFail();
        $this->assertTrue(AdmissionAccess::allows($application));
    }

    // ---- Public form hardening ---------------------------------------------------------

    public function test_admission_form_has_a_silent_honeypot(): void
    {
        $this->foundation();

        $this->post('/admission', ['first_name' => 'Bot', 'terms' => '1', 'website' => 'http://spam.example'])->assertRedirect();
        $this->assertSame(0, OnlineAdmission::count());
    }

    public function test_admission_rejects_a_class_of_another_school(): void
    {
        $this->foundation();
        $other = $this->otherSchool();
        $foreign = SchoolClass::create(['name' => 'Foreign Class', 'status' => true, 'school_id' => $other->id]);

        $this->post('/admission', ['first_name' => 'Asha', 'class_id' => $foreign->id, 'terms' => '1'])
            ->assertSessionHasErrors('class_id');
        $this->assertSame(0, OnlineAdmission::count());
    }

    public function test_rsvp_headcount_is_capped_and_closed_after_the_event(): void
    {
        $this->foundation();
        $event = InviteeEvent::create(['title' => 'Annual Day', 'status' => 'published', 'event_at' => now()->addDays(3)]);
        $invitee = Invitee::create(['invitee_event_id' => $event->id, 'name' => 'Guest', 'guest_count' => 1]);

        $this->post('/invitation/'.$invitee->token, ['rsvp_status' => 'yes', 'rsvp_headcount' => 40])
            ->assertSessionHasErrors('rsvp_headcount');
        $this->post('/invitation/'.$invitee->token, ['rsvp_status' => 'yes', 'rsvp_headcount' => 2])
            ->assertSessionHasNoErrors();

        $past = InviteeEvent::create(['title' => 'Old Day', 'status' => 'published', 'event_at' => now()->subDay()]);
        $late = Invitee::create(['invitee_event_id' => $past->id, 'name' => 'Late Guest', 'guest_count' => 0]);
        $this->post('/invitation/'.$late->token, ['rsvp_status' => 'yes'])->assertForbidden();
        $this->assertSame('pending', $late->fresh()->rsvp_status ?? 'pending');
    }

    // ---- Uploads -----------------------------------------------------------------------

    public function test_enquiry_attachment_accepts_only_documents_on_a_private_disk(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->foundation();
        $this->userWith(FrontOfficePermissions::all());
        $base = ['name' => 'Parent', 'phone' => '9000000021', 'enquiry_date' => now()->toDateString(), 'status' => 'active'];

        Livewire::test(CreateAdmissionEnquiry::class)
            ->fillForm($base + ['attachment_path' => UploadedFile::fake()->createWithContent('x.html', '<script>alert(1)</script>')])
            ->call('create')
            ->assertHasFormErrors(['attachment_path']);

        Livewire::test(CreateAdmissionEnquiry::class)
            ->fillForm($base + ['attachment_path' => UploadedFile::fake()->create('big.pdf', 8000, 'application/pdf')])
            ->call('create')
            ->assertHasFormErrors(['attachment_path']);

        Livewire::test(CreateAdmissionEnquiry::class)
            ->fillForm($base + ['attachment_path' => UploadedFile::fake()->create('form.pdf', 50, 'application/pdf')])
            ->call('create')
            ->assertHasNoFormErrors();

        $path = AdmissionEnquiry::query()->firstOrFail()->attachment_path;
        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_postal_attachment_rejects_svg(): void
    {
        Storage::fake('local');
        $this->foundation();
        $this->userWith(FrontOfficePermissions::all());

        Livewire::test(ManagePostalReceives::class)
            ->callAction('create', [
                'title' => 'Letter', 'date' => now()->toDateString(),
                'attachment_path' => UploadedFile::fake()->createWithContent('x.svg', '<svg onload="alert(1)"/>'),
            ])
            ->assertHasActionErrors(['attachment_path']);

        $this->assertSame(0, PostalRecord::count());
    }

    public function test_attachment_download_is_authorised_and_tenant_scoped(): void
    {
        Storage::fake('local');
        $this->foundation();
        $other = $this->otherSchool();
        Storage::disk('local')->put('front-office/postal/a.pdf', '%PDF-1.4');

        $own = PostalRecord::create(['type' => 'receive', 'title' => 'Mine', 'date' => now()->toDateString(), 'attachment_path' => 'front-office/postal/a.pdf']);
        $foreign = PostalRecord::create(['type' => 'receive', 'title' => 'Theirs', 'date' => now()->toDateString(), 'attachment_path' => 'front-office/postal/a.pdf', 'school_id' => $other->id]);

        $this->userWith([]);
        $this->get(route('classivo-front-office.attachment', ['postal', $own->id]))->assertForbidden();

        $this->userWith(['front_office.postal_records.view']);
        $this->get(route('classivo-front-office.attachment', ['postal', $own->id]))->assertOk();
        $this->get(route('classivo-front-office.attachment', ['postal', $foreign->id]))->assertNotFound();
    }

    public function test_visitor_photos_are_images_on_a_private_disk_behind_the_view_permission(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->foundation();
        $this->userWith(FrontOfficePermissions::all());
        $base = ['name' => 'Guest', 'meeting_with_type' => 'other', 'num_persons' => 1, 'date' => now()->toDateString()];

        Livewire::test(ManageVisitors::class)
            ->callAction('create', $base + ['id_photo_path' => UploadedFile::fake()->createWithContent('id.svg', '<svg onload="alert(1)"/>')])
            ->assertHasActionErrors(['id_photo_path']);
        $this->assertSame(0, Visitor::count());

        Livewire::test(ManageVisitors::class)
            ->callAction('create', $base + ['id_photo_path' => UploadedFile::fake()->image('id.png')])
            ->assertHasNoActionErrors();

        $visitor = Visitor::query()->firstOrFail();
        Storage::disk('local')->assertExists($visitor->id_photo_path);
        Storage::disk('public')->assertMissing($visitor->id_photo_path);

        $this->get(route('classivo-front-office.attachment', ['visitor-id', $visitor->id]))->assertOk();

        $this->userWith([]);
        $this->get(route('classivo-front-office.attachment', ['visitor-id', $visitor->id]))->assertForbidden();
    }
}
