<?php

namespace Classivo\FrontOffice\Tests\Feature;

use Classivo\FrontOffice\Models\ContactEnquiry;
use Classivo\FrontOffice\Models\Invitee;
use Classivo\FrontOffice\Models\InviteeEvent;
use Classivo\FrontOffice\Models\OnlineAdmission;
use Classivo\FrontOffice\Tests\TestCase;

class PublicPagesTest extends TestCase
{
    public function test_admission_form_submit_and_status_lookup(): void
    {
        $this->foundation();
        $class = $this->makeClass();

        $this->get('/admission')->assertOk()->assertSee('Online Admission')->assertSee($class->name);

        $this->post('/admission', ['first_name' => 'Asha'])->assertSessionHasErrors('terms');

        $response = $this->post('/admission', [
            'first_name' => 'Asha', 'last_name' => 'Verma', 'class_id' => $class->id, 'terms' => '1',
            'guardian_phone' => '9000000011',
        ]);

        $application = OnlineAdmission::firstOrFail();
        $response->assertRedirect(route('classivo-front-office.admission.status', ['application_no' => $application->application_no]));

        $this->get('/admission/status?application_no='.$application->application_no)->assertOk()->assertSee('Asha Verma');
        $this->post('/admission/status', ['application_no' => 'OA-0000-0000'])->assertOk()->assertSee('No application found');
    }

    public function test_closed_admission_refuses_submissions_and_lookup_toggle_is_enforced(): void
    {
        $this->foundation();
        config(['classivo-front-office.admission.enabled' => false]);

        $this->get('/admission')->assertOk()->assertSee('currently closed');
        $this->post('/admission', ['first_name' => 'X', 'terms' => '1'])->assertForbidden();
        $this->assertSame(0, OnlineAdmission::count());

        config(['classivo-front-office.admission.status_lookup_enabled' => false]);
        $application = OnlineAdmission::create(['first_name' => 'Hidden']);
        $this->get('/admission/status?application_no='.$application->application_no)->assertOk()->assertDontSee('Hidden');
    }

    public function test_unlisted_form_fields_are_ignored(): void
    {
        $this->foundation();
        config(['classivo-front-office.admission.fields' => ['phone']]);

        $this->post('/admission', ['first_name' => 'Asha', 'phone' => '9000000012', 'guardian_name' => 'Ignored', 'terms' => '1']);

        $application = OnlineAdmission::firstOrFail();
        $this->assertSame('9000000012', $application->phone);
        $this->assertNull($application->guardian_name);
    }

    public function test_contact_form_creates_an_enquiry_and_honeypot_is_silent(): void
    {
        $this->foundation();

        $this->get('/contact-us')->assertOk();

        $this->post('/contact-us', ['name' => 'Visitor', 'message' => 'Hello'])->assertRedirect(route('classivo-front-office.contact'));
        $this->assertSame(1, ContactEnquiry::count());
        $this->assertSame('new', ContactEnquiry::first()->status);

        $this->post('/contact-us', ['name' => 'Bot', 'message' => 'Spam', 'website' => 'http://spam.example'])
            ->assertRedirect(route('classivo-front-office.contact'))
            ->assertSessionHas('status');
        $this->assertSame(1, ContactEnquiry::count());

        $this->post('/contact-us', ['name' => 'No message'])->assertSessionHasErrors('message');
    }

    public function test_invitation_rsvp_page(): void
    {
        $this->foundation();
        $event = InviteeEvent::create(['title' => 'Sports Day', 'status' => 'published']);
        $invitee = Invitee::create(['invitee_event_id' => $event->id, 'name' => 'Guest One', 'guest_count' => 1]);

        $this->get('/invitation/'.$invitee->token)->assertOk()->assertSee('Sports Day');
        $this->get('/invitation/unknown-token')->assertNotFound();

        $this->post('/invitation/'.$invitee->token, ['rsvp_status' => 'yes', 'rsvp_headcount' => 2])->assertRedirect();
        $this->assertSame('yes', $invitee->fresh()->rsvp_status);
        $this->assertSame(2, $invitee->fresh()->rsvp_headcount);

        $this->post('/invitation/'.$invitee->token, ['rsvp_status' => 'bogus'])->assertSessionHasErrors('rsvp_status');
    }
}
