<?php

namespace Classivo\Communication\Filament\Concerns;

use Classivo\Communication\Models\FeedbackCampaign;
use Classivo\Communication\Models\FeedbackQuestion;
use Classivo\Communication\Models\FeedbackSubmission;
use Classivo\Communication\Services\FeedbackService;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\Lang;
use Classivo\Core\Models\ClassTeacher;
use Classivo\Hr\Models\Staff;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

/**
 * Shared behaviour of the student and guardian feedback pages: give feedback
 * about a teacher, a class or the school; answer an open survey; follow your own
 * submissions and reply in their thread.
 */
abstract class FeedbackPortalPage extends SelfServicePage
{
    /** parent | student */
    abstract protected function submitterType(): string;

    abstract protected function submitterId(): ?int;

    /** @return array<int, int> class sections whose teachers can be rated */
    abstract protected function sectionIds(): array;

    /** @return list<string> campaign audiences addressed to this kind of person */
    abstract protected function campaignAudiences(): array;

    /** @return array<int, string> */
    protected function teacherOptions(): array
    {
        $userIds = ClassTeacher::query()->whereIn('class_section_id', $this->sectionIds() ?: [0])->pluck('teacher_id');

        return Staff::query()->whereIn('user_id', $userIds)->orderBy('first_name')->get()
            ->mapWithKeys(fn (Staff $s): array => [$s->id => $s->full_name])->all();
    }

    /** @return Collection<int, FeedbackCampaign> */
    protected function openCampaigns(): Collection
    {
        $sections = $this->sectionIds();

        return FeedbackCampaign::query()
            ->where('status', 'open')
            ->where(fn ($q) => $q->whereIn('audience', array_merge($this->campaignAudiences(), ['all']))
                ->orWhere(fn ($c) => $c->where('audience', 'class')->whereIn('class_section_id', $sections ?: [0])))
            ->get()
            ->filter(fn (FeedbackCampaign $c): bool => $c->isAcceptingResponses())
            ->values();
    }

    /** @return array<int, Component> */
    protected function questionComponents(int $campaignId): array
    {
        if (! $campaignId) {
            return [];
        }

        return FeedbackCampaign::query()->with('questions')->find($campaignId)?->questions
            ->map(function (FeedbackQuestion $q) {
                $name = 'answers.'.$q->id;

                return match ($q->type) {
                    'rating' => Select::make($name)->label($q->label)->options(array_combine(range(1, 5), range(1, 5))),
                    'scale' => Select::make($name)->label($q->label)->options(array_combine(range(1, 10), range(1, 10))),
                    'choice' => Select::make($name)->label($q->label)->options(array_combine((array) $q->options, (array) $q->options)),
                    default => Textarea::make($name)->label($q->label)->rows(2),
                };
            })->all() ?? [];
    }

    /** @return list<Action> */
    protected function headerActions(): array
    {
        return [
            Action::make('giveFeedback')->label(Lang::t('feedback.give'))->icon(Heroicon::OutlinedPlus)
                ->authorize(fn (): bool => P::can(P::FEEDBACK_SUBMIT))
                ->schema([
                    Select::make('subject_type')->label(Lang::t('feedback.about'))
                        ->options(collect(FeedbackSubmission::SUBJECT_TYPES)->mapWithKeys(fn ($s) => [$s => Lang::t('feedback.subject.'.$s)])->all())
                        ->default('teacher')->required()->live(),
                    Select::make('teacher_id')->label(Lang::t('fields.teacher'))->searchable()
                        ->options(fn (): array => $this->teacherOptions())
                        ->visible(fn (Get $get): bool => $get('subject_type') === 'teacher')
                        ->required(fn (Get $get): bool => $get('subject_type') === 'teacher'),
                    Select::make('category')->label(Lang::t('fields.category'))->required()
                        ->options(collect(FeedbackSubmission::CATEGORIES)->mapWithKeys(fn ($c) => [$c => Lang::t('feedback.category.'.$c)])->all()),
                    Select::make('overall_rating')->label(Lang::t('fields.rating'))->required()->options(array_combine(range(1, 5), range(1, 5))),
                    Textarea::make('message')->label(Lang::t('fields.message'))->rows(3)->maxLength(2000),
                ])
                ->action(function (array $data): void {
                    app(FeedbackService::class)->submit([
                        'submitter_type' => $this->submitterType(),
                        'submitter_id' => $this->submitterId(),
                        'submitted_by' => auth()->id(),
                        'subject_type' => $data['subject_type'],
                        'subject_id' => $data['subject_type'] === 'teacher' ? $data['teacher_id'] : ($data['subject_type'] === 'class' ? ($this->sectionIds()[0] ?? null) : null),
                        'category' => $data['category'],
                        'overall_rating' => $data['overall_rating'],
                        'message' => $data['message'] ?? null,
                    ]);

                    Notification::make()->success()->title(Lang::t('feedback.thanks'))->send();
                }),
            Action::make('answerSurvey')->label(Lang::t('feedback.answer_survey'))->icon(Heroicon::OutlinedClipboardDocumentList)
                ->authorize(fn (): bool => P::can(P::FEEDBACK_SUBMIT))
                ->visible(fn (): bool => $this->openCampaigns()->isNotEmpty())
                ->schema([
                    Select::make('feedback_campaign_id')->label(Lang::t('feedback.survey'))->required()->live()
                        ->options(fn (): array => $this->openCampaigns()->pluck('title', 'id')->all()),
                    Group::make()->schema(fn (Get $get): array => $this->questionComponents((int) $get('feedback_campaign_id')))->columns(1),
                    Select::make('overall_rating')->label(Lang::t('fields.rating'))->options(array_combine(range(1, 5), range(1, 5))),
                    Textarea::make('message')->label(Lang::t('fields.message'))->rows(2),
                    Toggle::make('is_anonymous')->label(Lang::t('feedback.anonymous_toggle'))
                        ->visible(fn (Get $get): bool => (bool) FeedbackCampaign::query()->whereKey((int) $get('feedback_campaign_id'))->value('allow_anonymous')),
                ])
                ->action(function (array $data): void {
                    app(FeedbackService::class)->submit([
                        'submitter_type' => $this->submitterType(),
                        'submitter_id' => $this->submitterId(),
                        'submitted_by' => auth()->id(),
                        'feedback_campaign_id' => $data['feedback_campaign_id'],
                        'overall_rating' => $data['overall_rating'] ?? null,
                        'message' => $data['message'] ?? null,
                        'is_anonymous' => $data['is_anonymous'] ?? false,
                    ], (array) ($data['answers'] ?? []));

                    Notification::make()->success()->title(Lang::t('feedback.survey_thanks'))->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => FeedbackSubmission::query()->where('submitted_by', auth()->id()))
            ->headerActions($this->headerActions())
            ->columns([
                TextColumn::make('created_at')->label(Lang::t('fields.received_at'))->date()->sortable(),
                TextColumn::make('about')->label(Lang::t('fields.about'))->state(fn (FeedbackSubmission $r): string => $r->subjectLabel()),
                TextColumn::make('category')->label(Lang::t('fields.category'))->placeholder('-')
                    ->formatStateUsing(fn (?string $state): string => $state ? Lang::t('feedback.category.'.$state) : '-'),
                TextColumn::make('overall_rating')->label(Lang::t('fields.rating'))->placeholder('-')->formatStateUsing(fn ($state): string => $state ? $state.' / 5' : '-'),
                TextColumn::make('status')->label(Lang::t('fields.status'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Lang::t('feedback.status.'.$state))
                    ->color(fn (?string $state): string => FeedbackSubmission::STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('replies_count')->label(Lang::t('fields.replies'))->counts('replies')->badge()->color('gray'),
            ])
            ->recordActions([
                Action::make('thread')->label(Lang::t('feedback.thread'))->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->modalSubmitActionLabel(Lang::t('actions.send'))
                    ->modalDescription(fn (FeedbackSubmission $record): string => $record->replies->map(fn ($x) => ($x->author?->name ?? Lang::t('feedback.reply_roles.'.($x->author_role ?? 'admin'))).': '.$x->message)->implode("\n") ?: Lang::t('feedback.no_replies'))
                    ->visible(fn (FeedbackSubmission $record): bool => $record->status !== 'resolved')
                    ->schema([Textarea::make('message')->label(Lang::t('fields.message'))->required()->rows(2)])
                    ->action(fn (FeedbackSubmission $record, array $data) => $record->reply(auth()->id(), $data['message'], $this->submitterType())),
            ])
            ->defaultSort('id', 'desc');
    }
}
