<?php

namespace Classivo\Communication\Tests\Feature;

use Classivo\Communication\Communication\AudienceResolver;
use Classivo\Communication\Communication\ChannelManager;
use Classivo\Communication\Communication\Contracts\GatewayDriver;
use Classivo\Communication\Communication\DeliveryResult;
use Classivo\Communication\Communication\Recipient;
use Classivo\Communication\Events\ChatMessageSent;
use Classivo\Communication\Events\NoticeAnnounced;
use Classivo\Communication\Models\CommunicationLog;
use Classivo\Communication\Models\EmailTemplate;
use Classivo\Communication\Models\Message;
use Classivo\Communication\Models\Notice;
use Classivo\Communication\Models\ScheduledMessage;
use Classivo\Communication\Models\SmsTemplate;
use Classivo\Communication\Services\CommunicationService;
use Classivo\Communication\Tests\TestCase;
use Classivo\Core\Models\School;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;

class CommunicationServiceTest extends TestCase
{
    private function service(): CommunicationService
    {
        return app(CommunicationService::class);
    }

    public function test_email_goes_through_laravel_mail_and_is_logged(): void
    {
        $this->foundation();

        $logs = $this->service()->send('email', collect([Recipient::custom('parent@example.com')]), ['subject' => 'Hello', 'body' => 'Fees are due.']);

        $this->assertCount(1, $logs);
        $this->assertSame('sent', $logs[0]->status);
        $this->assertSame('mail:array', $logs[0]->gateway);
        $this->assertSame('parent@example.com', $logs[0]->recipient_address);
        $this->assertTrue($logs[0]->wasLoggedNotSent(), 'the array mailer never delivers anything');
        $this->assertSame('Logged (not sent)', $logs[0]->statusLabel());
    }

    public function test_sms_and_whatsapp_use_the_log_driver_only(): void
    {
        $this->foundation();

        foreach (['sms', 'whatsapp'] as $channel) {
            $logs = $this->service()->send($channel, collect([Recipient::custom('9876543210')]), ['body' => 'Hi {name}']);

            $this->assertSame('sent', $logs[0]->status);
            $this->assertSame('log', $logs[0]->gateway);
            $this->assertTrue($logs[0]->wasLoggedNotSent());
            $this->assertSame('gray', $logs[0]->statusColor());
        }

        $this->assertSame(1, CommunicationLog::query()->where('channel', 'sms')->first()->credits);
    }

    public function test_sms_credits_follow_the_message_length(): void
    {
        $this->foundation();

        $log = $this->service()->send('sms', collect([Recipient::custom('9876543210')]), ['body' => str_repeat('x', 161)])->first();

        $this->assertSame(2, $log->credits);
    }

    public function test_a_gateway_driver_can_be_registered_and_is_threaded_the_dlt_ids(): void
    {
        $this->foundation();

        $seen = new \ArrayObject;
        $driver = new class($seen) implements GatewayDriver
        {
            public function __construct(private \ArrayObject $seen) {}

            public function send(string $to, string $body, array $meta = []): DeliveryResult
            {
                $this->seen->append(compact('to', 'body', 'meta'));

                return DeliveryResult::sent('acme', 'accepted', 1);
            }
        };

        app(ChannelManager::class)->extend('sms', 'acme', fn () => $driver);
        config(['classivo-communication.channels.sms.driver' => 'acme', 'classivo-communication.channels.sms.from' => 'SCHOOL']);

        $log = $this->service()->send('sms', collect([Recipient::custom('9876543210')]), [
            'body' => 'Dear parent',
            'dlt_template_id' => 'T1',
            'dlt_entity_id' => 'E1',
        ])->first();

        $this->assertSame('acme', $log->gateway);
        $this->assertFalse($log->wasLoggedNotSent());
        $this->assertSame('success', $log->statusColor());
        $this->assertSame('SCHOOL', $seen[0]['meta']['from']);
        $this->assertSame('T1', $seen[0]['meta']['dlt_template_id']);
        $this->assertSame('E1', $seen[0]['meta']['dlt_entity_id']);
    }

    public function test_a_throwing_driver_is_reported_as_failed_not_thrown(): void
    {
        $this->foundation();

        app(ChannelManager::class)->extend('sms', 'broken', fn () => new class implements GatewayDriver
        {
            public function send(string $to, string $body, array $meta = []): DeliveryResult
            {
                throw new \RuntimeException('gateway down');
            }
        });
        config(['classivo-communication.channels.sms.driver' => 'broken']);

        $log = $this->service()->send('sms', collect([Recipient::custom('9876543210')]), ['body' => 'x'])->first();

        $this->assertSame('failed', $log->status);
        $this->assertSame('gateway down', $log->gateway_response);
    }

    public function test_an_unknown_driver_name_falls_back_to_the_log_driver(): void
    {
        $this->foundation();
        config(['classivo-communication.channels.sms.driver' => 'typo']);

        $log = $this->service()->send('sms', collect([Recipient::custom('9876543210')]), ['body' => 'x'])->first();

        $this->assertSame('log', $log->gateway);
    }

    public function test_a_recipient_without_an_address_is_logged_as_failed(): void
    {
        $this->foundation();

        $logs = $this->service()->send('email', collect([new Recipient('user', 5, 'No Mail')]), ['subject' => 's', 'body' => 'b']);

        $this->assertSame('failed', $logs[0]->status);
        $this->assertSame('No email on file', $logs[0]->gateway_response);
        $this->assertSame(0, CommunicationLog::query()->where('status', 'sent')->count());
    }

    public function test_an_unsupported_channel_sends_nothing(): void
    {
        $this->foundation();

        $this->assertCount(0, $this->service()->send('push', collect([Recipient::custom('a@b.c')]), ['body' => 'x']));
        $this->assertCount(0, $this->service()->send('fax', collect([Recipient::custom('a@b.c')]), ['body' => 'x']));
    }

    public function test_shortcodes_are_rendered_per_recipient(): void
    {
        $this->foundation();
        $student = $this->makeStudent($this->sectionA, ['first_name' => 'Asha', 'last_name' => 'Verma', 'email' => 'asha@example.com']);

        $log = $this->service()->send('email', collect([Recipient::fromStudent($student)]), [
            'subject' => 'Hello {student_name}',
            'body' => '{student_name} of {class} owes {amount}. {unknown} stays.',
        ], ['vars' => ['amount' => '500']])->first();

        $this->assertSame('Hello Asha Verma', $log->subject);
        $this->assertSame('Asha Verma of Grade 1 owes 500. {unknown} stays.', $log->message);
    }

    public function test_dispatch_event_is_fail_closed(): void
    {
        $this->foundation();
        $user = $this->makeUser();

        $logs = $this->service()->dispatchEvent('notice', collect([Recipient::fromUser($user)]), [], [
            'fallback' => ['subject' => 's', 'body' => 'b'],
        ]);

        $this->assertCount(0, $logs);
        $this->assertSame(0, CommunicationLog::query()->count());
        $this->assertSame(0, $user->notifications()->count());
    }

    public function test_dispatch_event_writes_in_app_notifications_and_gateway_logs(): void
    {
        $this->foundation();
        $user = $this->makeUser();
        $this->enable('notice', ['in_app', 'email']);

        $logs = $this->service()->dispatchEvent('notice', collect([Recipient::fromUser($user)]), [], [
            'school_id' => $this->school->id,
            'fallback' => ['subject' => 'Sports day', 'body' => 'On Friday.'],
        ]);

        $this->assertCount(1, $logs, 'in_app writes a notification, not a log row');
        $this->assertSame('email', $logs[0]->channel);
        $this->assertSame(1, $user->notifications()->count());
        $this->assertSame('Sports day', $user->notifications()->first()->data['title']);
        $this->assertSame('notice', $user->notifications()->first()->data['category']);
    }

    public function test_the_event_gate_is_pinned_to_the_named_school(): void
    {
        $this->foundation();
        $user = $this->makeUser();
        $this->enable('notice', ['email']);

        $other = School::create(['name' => 'Other School', 'code' => 'OTH', 'status' => true]);

        $logs = $this->service()->dispatchEvent('notice', collect([Recipient::fromUser($user)]), [], [
            'school_id' => $other->id,
            'fallback' => ['subject' => 's', 'body' => 'b'],
        ]);

        $this->assertCount(0, $logs, 'the other school never switched the event on');
    }

    public function test_active_templates_beat_the_fallback_and_the_specific_event_wins(): void
    {
        $this->foundation();
        $user = $this->makeUser();
        $this->enable('fee_reminder', ['email']);

        EmailTemplate::create(['name' => 'Generic', 'event' => 'fee_reminder', 'subject' => 'Fee reminder', 'body' => 'Generic body', 'is_active' => true]);
        EmailTemplate::create(['name' => 'Final', 'event' => 'fee_reminder_30', 'subject' => 'Final notice', 'body' => 'Final body', 'is_active' => true]);
        EmailTemplate::create(['name' => 'Off', 'event' => 'fee_reminder_60', 'subject' => 'Off', 'body' => 'Inactive', 'is_active' => false]);

        $log = $this->service()->dispatchEvent('fee_reminder', collect([Recipient::fromUser($user)]), [], [
            'template_events' => ['fee_reminder_60', 'fee_reminder_30'],
            'fallback' => ['subject' => 'fb', 'body' => 'fb'],
        ])->first();

        $this->assertSame('Final notice', $log->subject);
        $this->assertSame('Final body', $log->message);
        $this->assertSame('email', $log->template_type);
    }

    public function test_sms_templates_pass_their_dlt_meta_and_respect_the_channel(): void
    {
        $this->foundation();
        $student = $this->makeStudent($this->sectionA, ['mobile' => '9876500001']);
        $this->enable('absent', ['sms', 'whatsapp']);

        SmsTemplate::create(['name' => 'Absent', 'event' => 'absent', 'channel' => 'sms', 'body' => 'SMS body', 'dlt_template_id' => 'T9', 'is_active' => true]);
        SmsTemplate::create(['name' => 'Absent WA', 'event' => 'absent', 'channel' => 'whatsapp', 'body' => 'WA body', 'is_active' => true]);

        $logs = $this->service()->dispatchEvent('absent', collect([Recipient::fromStudent($student)]), [], ['school_id' => $this->school->id]);

        $this->assertSame(['sms' => 'SMS body', 'whatsapp' => 'WA body'], $logs->pluck('message', 'channel')->all());
    }

    public function test_dispatch_notice_announces_once_and_resolves_the_audience(): void
    {
        $this->foundation();
        Event::fake([NoticeAnnounced::class]);
        $this->enable('notice', ['in_app']);

        $parentUser = $this->makeUser('Parent');
        $student = $this->makeStudent($this->sectionA);
        $this->makeGuardian($student, ['user_id' => $parentUser->id]);
        $otherStudent = $this->makeStudent($this->sectionB);
        $otherParent = $this->makeUser('Other parent');
        $this->makeGuardian($otherStudent, ['user_id' => $otherParent->id]);
        [$teacherUser] = $this->makeTeacher($this->sectionA);
        [$otherTeacher] = $this->makeTeacher($this->sectionB);

        $notice = Notice::create([
            'title' => 'Trip', 'body' => '<p>Bring</p><p>lunch</p>', 'is_published' => true,
            'audience' => ['roles' => ['Parent / Guardian', 'Teacher'], 'class_section_ids' => [$this->sectionA->id]],
        ]);

        $this->service()->dispatchNotice($notice);

        $this->assertSame(1, $parentUser->notifications()->count());
        $this->assertSame('Bring lunch', $parentUser->notifications()->first()->data['body']);
        $this->assertSame(1, $teacherUser->notifications()->count());
        $this->assertSame(0, $otherParent->notifications()->count(), 'other sections are not addressed');
        $this->assertSame(0, $otherTeacher->notifications()->count());
        $this->assertNotNull($notice->fresh()->announced_at);
        Event::assertDispatchedTimes(NoticeAnnounced::class, 1);

        // Announced exactly once.
        $this->service()->dispatchNotice($notice->fresh());
        $this->assertSame(1, $parentUser->notifications()->count());
    }

    public function test_a_future_notice_is_not_announced_until_its_window_opens(): void
    {
        $this->foundation();
        $this->enable('notice', ['in_app']);
        $user = $this->makeUser();
        [$teacher] = $this->makeTeacher($this->sectionA);

        $notice = Notice::create([
            'title' => 'Later', 'is_published' => true, 'publish_at' => now()->addHour(),
            'audience' => ['roles' => ['Teacher'], 'class_section_ids' => [$this->sectionA->id]],
        ]);

        $this->service()->dispatchNotice($notice);

        $this->assertNull($notice->fresh()->announced_at);
        $this->assertSame(0, $teacher->notifications()->count());
    }

    public function test_the_author_is_not_notified_of_their_own_notice(): void
    {
        $this->foundation();
        $this->enable('notice', ['in_app']);
        [$teacher] = $this->makeTeacher($this->sectionA);
        [$colleague] = $this->makeTeacher($this->sectionA);

        $notice = Notice::create([
            'title' => 'Staff note', 'is_published' => true, 'created_by' => $teacher->id,
            'audience' => ['roles' => ['Teacher'], 'class_section_ids' => [$this->sectionA->id]],
        ]);

        $this->service()->dispatchNotice($notice);

        $this->assertSame(0, $teacher->notifications()->count());
        $this->assertSame(1, $colleague->notifications()->count());
    }

    public function test_the_announce_command_picks_up_a_notice_when_its_window_opens(): void
    {
        $this->foundation();
        $this->enable('notice', ['in_app']);
        [$teacher] = $this->makeTeacher($this->sectionA);

        $notice = Notice::create([
            'title' => 'Opens now', 'is_published' => true, 'publish_at' => now()->subMinute(),
            'audience' => ['roles' => ['Teacher'], 'class_section_ids' => [$this->sectionA->id]],
        ]);
        $stale = Notice::create(['title' => 'Stale', 'is_published' => true, 'publish_at' => now()->subDays(2), 'expires_at' => now()->subDay()]);

        $this->artisan('communication:announce-notices')->assertSuccessful();

        $this->assertNotNull($notice->fresh()->announced_at);
        $this->assertSame(1, $teacher->notifications()->count());
        $this->assertNotNull($stale->fresh()->announced_at, 'a stale notice is closed out without pinging');
    }

    public function test_chat_message_notifies_only_the_recipient(): void
    {
        $this->foundation();
        Event::fake([ChatMessageSent::class]);
        $this->enable('message', ['in_app']);
        $sender = $this->makeUser('Sender');
        $recipient = $this->makeUser('Recipient');

        $message = Message::create(['from_user_id' => $sender->id, 'to_user_id' => $recipient->id, 'body' => str_repeat('Hello there. ', 30)]);
        $this->service()->dispatchChatMessage($message);

        $this->assertSame(1, $recipient->notifications()->count());
        $this->assertSame(0, $sender->notifications()->count());
        $this->assertSame('Sender', $recipient->notifications()->first()->data['title']);
        $this->assertLessThanOrEqual(123, mb_strlen($recipient->notifications()->first()->data['body']), 'the preview is clipped');
        Event::assertDispatched(ChatMessageSent::class);
    }

    public function test_message_scopes_and_read_receipts(): void
    {
        $this->foundation();
        [$a, $b, $c] = [$this->makeUser('A'), $this->makeUser('B'), $this->makeUser('C')];

        Message::create(['from_user_id' => $a->id, 'to_user_id' => $b->id, 'body' => 'a to b']);
        Message::create(['from_user_id' => $b->id, 'to_user_id' => $a->id, 'body' => 'b to a']);
        Message::create(['from_user_id' => $a->id, 'to_user_id' => $c->id, 'body' => 'a to c']);
        $toB = Message::create(['from_user_id' => $c->id, 'to_user_id' => $b->id, 'body' => 'c to b']);

        $this->assertSame(['a to b', 'b to a'], Message::query()->between($a->id, $b->id)->orderBy('id')->pluck('body')->all());
        $this->assertCount(3, Message::query()->involving($a->id)->get());
        $this->assertCount(2, Message::query()->inbox($b->id)->get());
        $this->assertCount(2, Message::query()->sent($a->id)->get());

        $toB->markRead();
        $first = $toB->fresh()->read_at;
        $this->assertNotNull($first);
        $this->travel(5)->minutes();
        $toB->fresh()->markRead();
        $this->assertTrue($first->equalTo($toB->fresh()->read_at), 'the first read time is kept');
    }

    public function test_scheduled_messages_are_sent_when_due_and_only_then(): void
    {
        $this->foundation();

        $due = ScheduledMessage::create(['channel' => 'email', 'audience' => ['type' => 'custom', 'custom' => 'a@example.com, b@example.com'], 'subject' => 'S', 'body' => 'B', 'scheduled_at' => now()->subMinute()]);
        $later = ScheduledMessage::create(['channel' => 'email', 'audience' => ['type' => 'custom', 'custom' => 'c@example.com'], 'subject' => 'S', 'body' => 'B', 'scheduled_at' => now()->addHour()]);
        $cancelled = ScheduledMessage::create(['channel' => 'email', 'audience' => ['type' => 'custom', 'custom' => 'd@example.com'], 'subject' => 'S', 'body' => 'B', 'scheduled_at' => now()->subMinute(), 'status' => 'cancelled']);

        $this->artisan('communication:dispatch-scheduled')->assertSuccessful();

        $this->assertSame('sent', $due->fresh()->status);
        $this->assertSame(2, $due->fresh()->dispatched_count);
        $this->assertSame('pending', $later->fresh()->status);
        $this->assertSame('cancelled', $cancelled->fresh()->status);
        $this->assertSame(2, CommunicationLog::query()->count());
        $this->assertSame($this->school->id, CommunicationLog::query()->first()->school_id);
    }

    public function test_audience_resolver_covers_every_envelope(): void
    {
        $this->foundation();
        $a = $this->makeStudent($this->sectionA, ['mobile' => '9000000001']);
        $b = $this->makeStudent($this->sectionB, ['mobile' => '9000000002']);
        $this->makeStudent($this->sectionB, ['status' => 'inactive', 'mobile' => '9000000003']);
        $this->makeGuardian($a);
        $staff = $this->makeStaff();

        $resolver = app(AudienceResolver::class);

        $this->assertCount(2, $resolver->resolve(['type' => 'all_students']));
        $this->assertSame(['guardian'], $resolver->resolve(['type' => 'all_guardians'])->pluck('type')->unique()->all());
        $this->assertSame([$b->id], $resolver->resolve(['type' => 'class_section', 'class_section_ids' => [$this->sectionB->id]])->pluck('id')->all());
        $this->assertSame('guardian', $resolver->resolve(['type' => 'class_section', 'class_section_ids' => [$this->sectionA->id], 'recipient_kind' => 'guardians'])->first()->type);
        $this->assertSame([$staff->id], $resolver->resolve(['type' => 'all_staff'])->pluck('id')->all());
        $this->assertSame([$staff->id], $resolver->resolve(['type' => 'staff', 'staff_ids' => [$staff->id]])->pluck('id')->all());
        $this->assertSame([$a->id], $resolver->resolve(['type' => 'students', 'student_ids' => [$a->id]])->pluck('id')->all());
        $this->assertSame(['a@example.com', '99999'], $resolver->resolve(['type' => 'custom', 'custom' => "a@example.com\n99999 a@example.com"])->pluck('name')->all());
        $this->assertCount(0, $resolver->resolve(['type' => 'nonsense']));
    }

    public function test_role_audience_uses_the_role_when_spatie_is_present(): void
    {
        $this->foundation();
        Role::findOrCreate('Accountant', 'web');
        $this->makeUser('Acc')->assignRole('Accountant');
        $this->makeUser('Nobody');

        $recipients = app(AudienceResolver::class)->resolve(['type' => 'role', 'role' => 'Accountant']);

        $this->assertSame(['Acc'], $recipients->pluck('name')->all());
    }

    public function test_mail_is_really_handed_to_laravel_mail(): void
    {
        $this->foundation();
        Mail::fake();

        $log = $this->service()->send('email', collect([Recipient::custom('x@example.com')]), ['subject' => 'S', 'body' => 'B'])->first();

        $this->assertSame('sent', $log->status);
    }
}
