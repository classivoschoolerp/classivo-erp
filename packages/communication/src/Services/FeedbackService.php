<?php

namespace Classivo\Communication\Services;

use Classivo\Communication\Models\FeedbackCampaign;
use Classivo\Communication\Models\FeedbackSubmission;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Validates and stores a feedback submission, with the answers to a survey's questions. */
class FeedbackService
{
    /**
     * @param  array<string, mixed>  $data  submitter_type, submitter_id, submitted_by, subject_type, subject_id,
     *                                      category, is_anonymous, overall_rating, message, feedback_campaign_id
     * @param  array<int|string, mixed>  $answers  question id => value
     */
    public function submit(array $data, array $answers = []): FeedbackSubmission
    {
        $campaign = ! empty($data['feedback_campaign_id'])
            ? FeedbackCampaign::query()->with('questions')->find($data['feedback_campaign_id'])
            : null;

        if (! empty($data['feedback_campaign_id']) && $campaign === null) {
            throw ValidationException::withMessages(['feedback_campaign_id' => __('classivo-communication::communication.feedback.errors.no_campaign')]);
        }

        if ($campaign !== null && ! $campaign->isAcceptingResponses()) {
            throw ValidationException::withMessages(['feedback_campaign_id' => __('classivo-communication::communication.feedback.errors.closed')]);
        }

        $anonymous = (bool) ($data['is_anonymous'] ?? false);

        if ($anonymous && $campaign !== null && ! $campaign->allow_anonymous) {
            throw ValidationException::withMessages(['is_anonymous' => __('classivo-communication::communication.feedback.errors.no_anonymous')]);
        }

        $rows = $campaign ? $this->answerRows($campaign, $answers) : [];

        return DB::transaction(function () use ($data, $campaign, $anonymous, $rows): FeedbackSubmission {
            $submission = FeedbackSubmission::create([
                'feedback_campaign_id' => $campaign?->id,
                'submitter_type' => $anonymous ? 'anonymous' : ($data['submitter_type'] ?? 'parent'),
                'submitter_id' => $anonymous ? null : ($data['submitter_id'] ?? null),
                'submitted_by' => $data['submitted_by'] ?? null,
                'subject_type' => $data['subject_type'] ?? ($campaign?->teacher_id ? 'teacher' : 'school'),
                'subject_id' => $data['subject_id'] ?? $campaign?->teacher_id,
                'category' => $data['category'] ?? null,
                'is_anonymous' => $anonymous,
                'overall_rating' => $data['overall_rating'] ?? null,
                'message' => $data['message'] ?? null,
                'status' => 'open',
            ]);

            foreach ($rows as $row) {
                $submission->answers()->create($row + ['school_id' => $submission->school_id, 'branch_id' => $submission->branch_id]);
            }

            return $submission;
        });
    }

    /**
     * Turn raw answers into rows, validating each against its question type.
     *
     * @param  array<int|string, mixed>  $answers
     * @return array<int, array<string, mixed>>
     */
    private function answerRows(FeedbackCampaign $campaign, array $answers): array
    {
        $rows = [];

        foreach ($campaign->questions as $question) {
            $value = $answers[$question->id] ?? null;

            if ($value === null || $value === '') {
                continue;
            }

            $row = ['feedback_question_id' => $question->id];

            switch ($question->type) {
                case 'rating':
                case 'scale':
                    $max = $question->type === 'rating' ? 5 : 10;

                    if (! is_numeric($value) || (int) $value < 1 || (int) $value > $max) {
                        throw ValidationException::withMessages(['answers' => __('classivo-communication::communication.feedback.errors.bad_rating', ['question' => $question->label, 'max' => $max])]);
                    }

                    $row['rating'] = (int) $value;
                    break;
                case 'choice':
                    if (! in_array((string) $value, array_map('strval', (array) $question->options), true)) {
                        throw ValidationException::withMessages(['answers' => __('classivo-communication::communication.feedback.errors.bad_choice', ['question' => $question->label])]);
                    }

                    $row['choice'] = (string) $value;
                    break;
                default:
                    $row['text'] = (string) $value;
            }

            $rows[] = $row;
        }

        return $rows;
    }
}
