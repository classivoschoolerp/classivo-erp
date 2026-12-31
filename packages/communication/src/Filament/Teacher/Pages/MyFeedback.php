<?php

namespace Classivo\Communication\Filament\Teacher\Pages;

use BackedEnum;
use Classivo\Communication\Filament\Concerns\SelfServicePage;
use Classivo\Communication\Models\FeedbackSubmission;
use Classivo\Communication\Support\Actor;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\Lang;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Feedback parents and students gave about this teacher. Anonymous feedback stays anonymous. */
class MyFeedback extends SelfServicePage
{
    protected static string $navKey = 'teacher_feedback';

    protected static string $panelPermission = P::PANEL_TEACHER;

    protected static ?string $slug = 'teacher-feedback';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static ?int $navigationSort = 40;

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => FeedbackSubmission::query()->where('subject_type', 'teacher')->where('subject_id', Actor::staff()?->id ?? 0))
            ->columns([
                TextColumn::make('created_at')->label(Lang::t('fields.received_at'))->date()->sortable(),
                TextColumn::make('from')->label(Lang::t('fields.submitted_by'))->state(fn (FeedbackSubmission $r): string => $r->submitterName()),
                TextColumn::make('category')->label(Lang::t('fields.category'))->placeholder('-')
                    ->formatStateUsing(fn (?string $state): string => $state ? Lang::t('feedback.category.'.$state) : '-'),
                TextColumn::make('overall_rating')->label(Lang::t('fields.rating'))->placeholder('-'),
                TextColumn::make('message')->label(Lang::t('fields.message'))->limit(80)->wrap()->placeholder('-'),
                TextColumn::make('status')->label(Lang::t('fields.status'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Lang::t('feedback.status.'.$state))
                    ->color(fn (?string $state): string => FeedbackSubmission::STATUS_COLORS[$state] ?? 'gray'),
            ])
            ->recordActions([
                Action::make('reply')->label(Lang::t('actions.reply'))->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->visible(fn (FeedbackSubmission $r): bool => $r->status !== 'resolved')
                    ->authorize(fn (): bool => P::can(P::FEEDBACK_SUBMISSIONS_REPLY))
                    ->schema([Textarea::make('message')->label(Lang::t('fields.message'))->required()->rows(3)])
                    ->action(fn (FeedbackSubmission $r, array $data) => $r->reply(auth()->id(), $data['message'], 'teacher')),
            ])
            ->defaultSort('id', 'desc');
    }
}
