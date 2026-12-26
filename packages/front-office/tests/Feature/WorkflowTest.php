<?php

namespace Classivo\FrontOffice\Tests\Feature;

use Classivo\FrontOffice\Events\OnlineAdmissionFeePaid;
use Classivo\FrontOffice\Events\OnlineAdmissionSubmitted;
use Classivo\FrontOffice\Events\VisitorWaiting;
use Classivo\FrontOffice\Exceptions\FrontOfficeException;
use Classivo\FrontOffice\Models\AdmissionEnquiry;
use Classivo\FrontOffice\Models\EnquiryFollowup;
use Classivo\FrontOffice\Models\GatePass;
use Classivo\FrontOffice\Models\Invitee;
use Classivo\FrontOffice\Models\InviteeEvent;
use Classivo\FrontOffice\Models\Visitor;
use Classivo\FrontOffice\Services\OnlineAdmissionService;
use Classivo\FrontOffice\Services\VisitorNotifier;
use Classivo\FrontOffice\Tests\TestCase;
use Classivo\Students\Models\Student;
use Illuminate\Support\Facades\Event;

class WorkflowTest extends TestCase
{
    public function test_enquiry_is_numbered_and_followup_moves_the_next_date(): void
    {
        $this->foundation();

        $enquiry = AdmissionEnquiry::create(['name' => 'Sample Parent', 'phone' => '9000000010', 'enquiry_date' => now()->toDateString()]);
        $this->assertSame('FO-ENQ-0001', $enquiry->enquiry_no);
        $this->assertFalse($enquiry->isConverted());

        EnquiryFollowup::create([
            'admission_enquiry_id' => $enquiry->id,
            'follow_up_date' => now()->toDateString(),
            'next_follow_up_date' => now()->subDay()->toDateString(),
        ]);

        $enquiry->refresh();
        $this->assertTrue($enquiry->isOverdue());
        $this->assertSame(1, AdmissionEnquiry::overdueFollowUp()->count());

        $enquiry->update(['status' => 'lost']);
        $this->assertSame(0, AdmissionEnquiry::overdueFollowUp()->count());
    }

    public function test_visitor_check_out_computes_duration_and_notifier_fires_event(): void
    {
        $this->foundation();
        Event::fake([VisitorWaiting::class]);

        $visitor = Visitor::create(['name' => 'Guest', 'in_time' => '10:00', 'meeting_with_type' => 'other']);
        $this->assertMatchesRegularExpression('/^\d{6}-001$/', $visitor->token_no);

        // A walk-in names nobody: nothing is dispatched and the caller is told.
        $this->assertNull(app(VisitorNotifier::class)->waiting($visitor));
        Event::assertNotDispatched(VisitorWaiting::class);

        $student = $this->makeStudent();
        $visitor->update(['meeting_with_type' => 'student', 'meeting_with_id' => $student->id, 'num_persons' => 2]);

        $this->assertNotNull(app(VisitorNotifier::class)->waiting($visitor->fresh(), 'Urgent'));
        Event::assertDispatched(VisitorWaiting::class, fn ($e) => $e->hostId === $student->id && $e->persons === 2 && $e->note === 'Urgent');

        $visitor->checkOut('11:30');
        $this->assertSame(90, $visitor->duration_minutes);
        $this->assertSame('1h 30m', $visitor->duration);
        $this->assertTrue($visitor->isCheckedOut());
    }

    public function test_gate_pass_lifecycle(): void
    {
        $this->foundation();
        $student = $this->makeStudent();

        $pass = GatePass::create(['student_id' => $student->id, 'date' => now()->toDateString(), 'reason' => 'Doctor']);
        $this->assertSame('pending', $pass->status);

        $pass->markReturned(); // not out yet: ignored
        $this->assertSame('pending', $pass->fresh()->status);

        $pass->generate();
        $this->assertSame('out', $pass->status);
        $this->assertNotNull($pass->out_time);

        $pass->reject(); // only pending passes can be rejected
        $this->assertSame('out', $pass->fresh()->status);

        $pass->markReturned();
        $this->assertSame('returned', $pass->fresh()->status);

        $rejected = GatePass::create(['student_id' => $student->id, 'date' => now()->toDateString()]);
        $rejected->reject();
        $this->assertSame('rejected', $rejected->fresh()->status);
    }

    public function test_invitee_rsvp_headcount_and_check_in(): void
    {
        $this->foundation();
        $event = InviteeEvent::create(['title' => 'Annual Day', 'status' => 'published']);

        $a = Invitee::create(['invitee_event_id' => $event->id, 'name' => 'A', 'guest_count' => 2]);
        $b = Invitee::create(['invitee_event_id' => $event->id, 'name' => 'B']);
        $this->assertNotSame($a->token, $b->token);
        $this->assertSame('pending', $a->rsvp_status);

        $a->recordRsvp('yes');
        $this->assertSame(3, $a->rsvp_headcount);
        $b->recordRsvp('no', 5);
        $this->assertNull($b->rsvp_headcount);

        $a->checkIn();
        $summary = $event->rsvpSummary();
        $this->assertSame(['total' => 2, 'yes' => 1, 'no' => 1, 'maybe' => 0, 'pending' => 0, 'checked_in' => 1, 'expected_headcount' => 3], $summary);
    }

    public function test_apply_pay_and_convert_online_admission(): void
    {
        $this->foundation();
        $class = $this->makeClass();
        config(['classivo-front-office.admission.application_fee' => 250]);
        Event::fake([OnlineAdmissionSubmitted::class, OnlineAdmissionFeePaid::class]);

        $service = app(OnlineAdmissionService::class);
        $application = $service->apply([
            'first_name' => 'Asha', 'last_name' => 'Verma', 'class_id' => $class->id,
            'guardian_name' => 'Parent Verma', 'guardian_phone' => '9000000011', 'phone' => '9000000012',
        ]);

        $this->assertMatchesRegularExpression('/^OA-\d{4}-0001$/', $application->application_no);
        $this->assertSame('unpaid', $application->payment_status);
        $this->assertSame('250.00', $application->application_fee);
        Event::assertDispatched(OnlineAdmissionSubmitted::class, fn ($e) => $e->fee === 250.0 && $e->applicationNo === $application->application_no);

        $second = $service->apply(['first_name' => 'Second']);
        $this->assertStringEndsWith('-0002', $second->application_no);

        $service->markPaid($application, 'RCPT-1');
        $this->assertSame('paid', $application->fresh()->payment_status);
        Event::assertDispatched(OnlineAdmissionFeePaid::class, fn ($e) => $e->amount === 250.0 && $e->reference === 'RCPT-1');

        try {
            $service->markPaid($application);
            $this->fail('A paid application must not be paid twice.');
        } catch (FrontOfficeException $e) {
            $this->assertStringContainsString('already', $e->getMessage());
        }

        $student = $service->convert($application);
        $this->assertSame('Asha', $student->first_name);
        $this->assertSame('enrolled', $application->fresh()->status);
        $this->assertSame($student->id, $application->fresh()->converted_student_id);
        $this->assertSame(1, Student::count());

        // Idempotent: a second conversion returns the same student.
        $this->assertSame($student->id, $service->convert($application->fresh())->id);
        $this->assertSame(1, Student::count());

        // No class, no conversion.
        $this->expectException(FrontOfficeException::class);
        $service->convert($second);
    }
}
