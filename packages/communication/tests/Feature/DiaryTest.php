<?php

namespace Classivo\Communication\Tests\Feature;

use Classivo\Communication\Events\DiaryPublished;
use Classivo\Communication\Models\CommunicationLog;
use Classivo\Communication\Models\Diary;
use Classivo\Communication\Models\DiaryAcknowledgement;
use Classivo\Communication\Services\DiaryAudienceResolver;
use Classivo\Communication\Services\DiaryNotifier;
use Classivo\Communication\Tests\TestCase;
use Illuminate\Support\Facades\Event;

class DiaryTest extends TestCase
{
    private function entry(array $attrs = []): Diary
    {
        static $n = 0;
        $n++;

        return Diary::create(array_merge(['title' => 'Entry '.$n, 'type' => 'classwork'], $attrs));
    }

    public function test_a_draft_is_invisible_until_published(): void
    {
        $this->foundation();
        $student = $this->makeStudent($this->sectionA);
        $diary = $this->entry(['class_section_id' => $this->sectionA->id]);

        $visible = fn () => Diary::query()->visibleToStudent([$student->id], [$this->sectionA->id])->count();

        $this->assertFalse($diary->isPublished());
        $this->assertSame(0, $visible());

        Event::fake([DiaryPublished::class]);
        $diary->publish();

        $this->assertSame(1, $visible());
        Event::assertDispatched(DiaryPublished::class);
    }

    public function test_publish_is_idempotent_and_keeps_the_first_timestamp(): void
    {
        $this->foundation();
        $diary = $this->entry();

        $diary->publish();
        $first = $diary->fresh()->published_at;
        $this->travel(2)->hours();
        $diary->fresh()->publish();

        $this->assertTrue($first->equalTo($diary->fresh()->published_at));

        $diary->unpublish();
        $this->assertFalse($diary->fresh()->isPublished());
    }

    public function test_the_audience_ladder(): void
    {
        $this->foundation();
        $mine = $this->makeStudent($this->sectionA);
        $sibling = $this->makeStudent($this->sectionB);

        $circular = $this->entry(['title' => 'Circular', 'type' => 'circular', 'published_at' => now()]);
        $sectionA = $this->entry(['title' => 'A only', 'class_section_id' => $this->sectionA->id, 'published_at' => now()]);
        $sectionB = $this->entry(['title' => 'B only', 'class_section_id' => $this->sectionB->id, 'published_at' => now()]);
        $private = $this->entry(['title' => 'Private', 'student_id' => $mine->id, 'class_section_id' => $this->sectionA->id, 'published_at' => now()]);
        $this->entry(['title' => 'Private to sibling', 'student_id' => $sibling->id, 'published_at' => now()]);

        $titles = fn (array $students, array $sections) => Diary::query()->visibleToStudent($students, $sections)->orderBy('id')->pluck('title')->all();

        $this->assertSame(['Circular', 'A only', 'Private'], $titles([$mine->id], [$this->sectionA->id]));
        $this->assertSame(['Circular', 'A only', 'B only', 'Private', 'Private to sibling'], $titles([$mine->id, $sibling->id], [$this->sectionA->id, $this->sectionB->id]));
        $this->assertSame(['Circular'], $titles([], []));
    }

    public function test_the_audience_of_a_private_note_survives_a_disabled_student(): void
    {
        $this->foundation();
        $student = $this->makeStudent($this->sectionA, ['status' => 'inactive']);
        $private = $this->entry(['student_id' => $student->id]);
        $section = $this->entry(['class_section_id' => $this->sectionA->id]);

        $this->assertSame(1, $private->audienceStudents()->count());
        $this->assertSame(0, $section->audienceStudents()->count(), 'a section entry only addresses active students');
    }

    public function test_acknowledgement_is_idempotent_and_back_fills_the_read_time(): void
    {
        $this->foundation();
        $user = $this->makeUser();
        $diary = $this->entry(['requires_acknowledgement' => true, 'published_at' => now()]);

        $ack = DiaryAcknowledgement::create(['diary_id' => $diary->id, 'user_id' => $user->id]);
        $this->assertFalse($ack->isAcknowledged());

        $ack->acknowledge();
        $first = $ack->fresh()->acknowledged_at;
        $this->assertNotNull($ack->fresh()->read_at);

        $this->travel(1)->hour();
        $ack->fresh()->acknowledge('Noted, thanks');

        $this->assertTrue($first->equalTo($ack->fresh()->acknowledged_at));
        $this->assertSame('Noted, thanks', $ack->fresh()->parent_remark);
    }

    public function test_the_tracker_counts_a_child_signed_when_any_account_signed(): void
    {
        $this->foundation();
        $signed = $this->makeStudent($this->sectionA);
        $read = $this->makeStudent($this->sectionA);
        $pending = $this->makeStudent($this->sectionA);
        $this->makeStudent($this->sectionB); // outside the audience

        [$dad, $mum, $readUser] = [$this->makeUser('Dad'), $this->makeUser('Mum'), $this->makeUser('Reader')];
        $this->makeGuardian($signed, ['user_id' => $dad->id]);
        $this->makeGuardian($signed, ['user_id' => $mum->id]);
        $this->makeGuardian($read, ['user_id' => $readUser->id]);
        $this->makeGuardian($pending);

        $diary = $this->entry(['class_section_id' => $this->sectionA->id, 'requires_acknowledgement' => true, 'published_at' => now()]);

        DiaryAcknowledgement::create(['diary_id' => $diary->id, 'user_id' => $mum->id, 'read_at' => now()]);
        DiaryAcknowledgement::create(['diary_id' => $diary->id, 'user_id' => $dad->id, 'read_at' => now(), 'acknowledged_at' => now()]);
        DiaryAcknowledgement::create(['diary_id' => $diary->id, 'user_id' => $readUser->id, 'read_at' => now()]);

        $resolver = app(DiaryAudienceResolver::class);
        $status = $resolver->statusByStudent($diary, [$signed->id, $read->id, $pending->id]);

        $this->assertSame('acknowledged', $status[$signed->id]['status']);
        $this->assertSame('Dad', $status[$signed->id]['by']);
        $this->assertSame('read', $status[$read->id]['status']);
        $this->assertSame('pending', $status[$pending->id]['status']);
        $this->assertSame(['audience' => 3, 'acknowledged' => 1, 'read' => 1, 'pending' => 1], $resolver->summary($diary));
    }

    public function test_a_student_with_their_own_login_can_sign_for_themselves(): void
    {
        $this->foundation();
        $user = $this->makeUser('Senior');
        $student = $this->makeStudent($this->sectionA, ['user_id' => $user->id]);
        $diary = $this->entry(['class_section_id' => $this->sectionA->id, 'published_at' => now()]);

        DiaryAcknowledgement::create(['diary_id' => $diary->id, 'user_id' => $user->id, 'acknowledged_at' => now()]);

        $this->assertSame('acknowledged', app(DiaryAudienceResolver::class)->statusByStudent($diary, [$student->id])[$student->id]['status']);
    }

    public function test_outstanding_recipients_are_one_per_guardian_and_skip_signed_families(): void
    {
        $this->foundation();
        $first = $this->makeStudent($this->sectionA);
        $second = $this->makeStudent($this->sectionA);
        $signed = $this->makeStudent($this->sectionA);
        $noGuardian = $this->makeStudent($this->sectionA, ['email' => 'senior@example.com']);

        $shared = $this->makeGuardian($first);
        $shared->students()->attach($second->id, ['is_primary' => false, 'relation' => 'father']);
        $signedUser = $this->makeUser('Signer');
        $this->makeGuardian($signed, ['user_id' => $signedUser->id]);

        $diary = $this->entry(['class_section_id' => $this->sectionA->id, 'requires_acknowledgement' => true, 'published_at' => now()]);
        DiaryAcknowledgement::create(['diary_id' => $diary->id, 'user_id' => $signedUser->id, 'acknowledged_at' => now()]);

        $recipients = app(DiaryAudienceResolver::class)->outstandingRecipients($diary);

        $this->assertCount(2, $recipients, 'one guardian for two children + the student without a guardian');
        $this->assertEqualsCanonicalizing(['guardian', 'student'], $recipients->pluck('type')->all());
    }

    public function test_remind_nudges_the_outstanding_families_and_reports_how_many(): void
    {
        $this->foundation();
        $student = $this->makeStudent($this->sectionA);
        $this->makeGuardian($student, ['email' => 'parent@example.com']);
        $diary = $this->entry(['title' => 'Fee notice', 'class_section_id' => $this->sectionA->id, 'requires_acknowledgement' => true, 'published_at' => now()]);

        $sent = app(DiaryNotifier::class)->remind($diary, 'Please sign today.');

        $this->assertCount(1, $sent);
        $log = CommunicationLog::query()->where('event', 'diary_reminder')->first();
        $this->assertSame('parent@example.com', $log->recipient_address);
        $this->assertStringContainsString('Fee notice', $log->message);
        $this->assertStringContainsString('Please sign today.', $log->message);

        // Nobody outstanding: nobody nudged.
        $user = $this->makeUser();
        $student->guardians()->first()->update(['user_id' => $user->id]);
        DiaryAcknowledgement::create(['diary_id' => $diary->id, 'user_id' => $user->id, 'acknowledged_at' => now()]);
        $this->assertCount(0, app(DiaryNotifier::class)->remind($diary));
    }

    public function test_created_by_session_and_date_default_from_the_context(): void
    {
        $this->foundation();
        $user = $this->userWith([]);

        $diary = Diary::create(['title' => 'Defaults']);

        $this->assertSame($user->id, $diary->created_by);
        $this->assertSame($this->session->id, $diary->session_id);
        $this->assertSame(now()->toDateString(), $diary->date->toDateString());
    }
}
