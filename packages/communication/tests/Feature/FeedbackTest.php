<?php

namespace Classivo\Communication\Tests\Feature;

use Classivo\Communication\Models\CommunicationLog;
use Classivo\Communication\Models\FeedbackCampaign;
use Classivo\Communication\Models\FeedbackSubmission;
use Classivo\Communication\Services\FeedbackService;
use Classivo\Communication\Tests\TestCase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class FeedbackTest extends TestCase
{
    private function campaign(array $attrs = []): FeedbackCampaign
    {
        $campaign = FeedbackCampaign::create(array_merge(['title' => 'Term survey', 'type' => 'survey', 'audience' => 'parents', 'status' => 'open'], $attrs));
        $campaign->questions()->createMany([
            ['label' => 'Teaching', 'type' => 'rating', 'sort' => 1],
            ['label' => 'Pace', 'type' => 'scale', 'sort' => 2],
            ['label' => 'Best part', 'type' => 'choice', 'options' => ['Sports', 'Music'], 'sort' => 3],
            ['label' => 'Comments', 'type' => 'text', 'sort' => 4],
        ]);

        return $campaign->load('questions');
    }

    private function service(): FeedbackService
    {
        return app(FeedbackService::class);
    }

    public function test_a_survey_response_stores_typed_answers(): void
    {
        $this->foundation();
        $campaign = $this->campaign();
        [$rating, $scale, $choice, $text] = $campaign->questions->all();

        $submission = $this->service()->submit(
            ['feedback_campaign_id' => $campaign->id, 'submitter_type' => 'parent', 'submitted_by' => $this->makeUser()->id],
            [$rating->id => 5, $scale->id => 7, $choice->id => 'Music', $text->id => 'Lovely'],
        );

        $answers = $submission->answers()->orderBy('feedback_question_id')->get();
        $this->assertSame(4, $answers->count());
        $this->assertSame(5, $answers[0]->rating);
        $this->assertSame(7, $answers[1]->rating);
        $this->assertSame('Music', $answers[2]->choice);
        $this->assertSame('Lovely', $answers[3]->text);
        $this->assertSame('open', $submission->status);
    }

    public function test_invalid_answers_are_rejected_and_nothing_is_stored(): void
    {
        $this->foundation();
        $campaign = $this->campaign();
        [$rating, , $choice] = $campaign->questions->all();

        foreach ([[$rating->id => 6], [$rating->id => 0], [$choice->id => 'Chess']] as $answers) {
            try {
                $this->service()->submit(['feedback_campaign_id' => $campaign->id, 'submitted_by' => 1], $answers);
                $this->fail('expected a validation error');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('answers', $e->errors());
            }
        }

        $this->assertSame(0, FeedbackSubmission::query()->count());
    }

    public function test_a_closed_or_out_of_window_campaign_does_not_accept_responses(): void
    {
        $this->foundation();

        foreach ([
            $this->campaign(['status' => 'closed']),
            $this->campaign(['starts_at' => now()->addDay()]),
            $this->campaign(['ends_at' => now()->subDay()]),
        ] as $campaign) {
            $this->assertFalse($campaign->isAcceptingResponses());

            $this->expectException(ValidationException::class);
            $this->service()->submit(['feedback_campaign_id' => $campaign->id]);
        }
    }

    public function test_anonymous_answers_need_the_campaign_to_allow_them_and_hide_the_submitter(): void
    {
        $this->foundation();
        $user = $this->makeUser('Secret Parent');
        $strict = $this->campaign(['allow_anonymous' => false]);

        try {
            $this->service()->submit(['feedback_campaign_id' => $strict->id, 'is_anonymous' => true]);
            $this->fail('expected a validation error');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('is_anonymous', $e->errors());
        }

        $open = $this->campaign(['allow_anonymous' => true, 'title' => 'Anonymous allowed']);
        $submission = $this->service()->submit(['feedback_campaign_id' => $open->id, 'submitter_type' => 'parent', 'submitter_id' => 9, 'submitted_by' => $user->id, 'is_anonymous' => true]);

        $this->assertSame('Anonymous', $submission->submitterName());
        $this->assertSame('anonymous', $submission->submitter_type);
        $this->assertNull($submission->submitter_id);
    }

    public function test_a_missing_campaign_is_a_validation_error(): void
    {
        $this->foundation();

        $this->expectException(ValidationException::class);
        $this->service()->submit(['feedback_campaign_id' => 9999]);
    }

    public function test_new_feedback_notifies_the_subject_teacher_and_the_admin_role(): void
    {
        $this->foundation();
        [, $staff] = $this->makeTeacher($this->sectionA);
        Role::findOrCreate('Super Admin', 'web');
        $admin = $this->makeUser('Principal', ['email' => 'principal@example.com']);
        $admin->assignRole('Super Admin');

        $this->service()->submit(['subject_type' => 'teacher', 'subject_id' => $staff->id, 'category' => 'academic', 'submitted_by' => $this->makeUser()->id]);

        $addresses = CommunicationLog::query()->where('event', 'feedback_new')->pluck('recipient_address')->all();
        $this->assertEqualsCanonicalizing([$staff->email, 'principal@example.com'], $addresses);
    }

    public function test_reply_moves_open_to_in_progress_and_notifies_the_submitter(): void
    {
        $this->foundation();
        $parent = $this->makeUser('Parent');
        $this->enable('feedback_reply', ['in_app']);
        $submission = $this->service()->submit(['submitted_by' => $parent->id, 'subject_type' => 'school', 'message' => 'The bus is late']);
        $staffUser = $this->makeUser('Office');

        $submission->reply($staffUser->id, 'We are on it', 'admin');

        $this->assertSame('in_progress', $submission->fresh()->status);
        $this->assertSame(1, $submission->replies()->count());
        $this->assertSame(1, $parent->notifications()->count());
        $this->assertStringContainsString('We are on it', $parent->notifications()->first()->data['body']);

        // The submitter replying in their own thread does not notify themselves.
        $submission->reply($parent->id, 'Thanks', 'parent');
        $this->assertSame(1, $parent->notifications()->count());
    }

    public function test_anonymous_feedback_is_never_notified_back(): void
    {
        $this->foundation();
        $parent = $this->makeUser('Anon');
        $this->enable('feedback_reply', ['in_app']);
        $submission = $this->service()->submit(['submitted_by' => $parent->id, 'is_anonymous' => true, 'message' => 'Hidden']);

        $submission->reply($this->makeUser()->id, 'Reply', 'admin');
        $submission->resolve($this->makeUser()->id);

        $this->assertSame(0, $parent->notifications()->count());
        $this->assertSame(0, CommunicationLog::query()->where('event', 'feedback_resolved')->count());
    }

    public function test_resolve_stamps_the_resolver_and_emails_the_submitter(): void
    {
        $this->foundation();
        $parent = $this->makeUser('Parent', ['email' => 'parent@example.com']);
        $resolver = $this->makeUser('Resolver');
        $submission = $this->service()->submit(['submitted_by' => $parent->id, 'subject_type' => 'school']);

        $submission->resolve($resolver->id);

        $fresh = $submission->fresh();
        $this->assertSame('resolved', $fresh->status);
        $this->assertSame($resolver->id, $fresh->resolved_by);
        $this->assertNotNull($fresh->resolved_at);
        $this->assertSame('parent@example.com', CommunicationLog::query()->where('event', 'feedback_resolved')->first()->recipient_address);
    }

    public function test_subject_labels(): void
    {
        $this->foundation();
        [, $staff] = $this->makeTeacher($this->sectionA);

        $teacher = $this->service()->submit(['subject_type' => 'teacher', 'subject_id' => $staff->id]);
        $class = $this->service()->submit(['subject_type' => 'class', 'subject_id' => $this->sectionA->id]);
        $school = $this->service()->submit(['subject_type' => 'school']);

        $this->assertSame($staff->full_name, $teacher->subjectLabel());
        $this->assertSame($this->sectionA->name, $class->subjectLabel());
        $this->assertSame('The school', $school->subjectLabel());
    }
}
