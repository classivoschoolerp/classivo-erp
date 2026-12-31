<?php

namespace Classivo\Communication\Filament\Resources;

use BackedEnum;
use Classivo\Communication\Filament\Resources\Pages\ManageFeedbackSubmissions;
use Classivo\Communication\Models\FeedbackSubmission;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\Lang;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Feedback inbox: review, reply to and resolve what parents, students and staff submitted. */
class FeedbackSubmissionResource extends CommunicationResource
{
    protected static string $permissionPrefix = 'feedback.submissions';

    protected static string $navKey = 'feedback_submissions';

    protected static ?string $model = FeedbackSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static ?int $navigationSort = 61;

    protected static function permissionFor(string $action): ?string
    {
        return in_array($action, ['viewAny', 'view'], true) ? P::FEEDBACK_SUBMISSIONS_VIEW : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextEntry::make('submitter')->label(Lang::t('fields.submitted_by'))->state(fn (FeedbackSubmission $r): string => $r->submitterName()),
            TextEntry::make('subject')->label(Lang::t('fields.about'))->state(fn (FeedbackSubmission $r): string => $r->subjectLabel()),
            TextEntry::make('category')->label(Lang::t('fields.category'))->placeholder('-')
                ->formatStateUsing(fn (?string $state): string => $state ? Lang::t('feedback.category.'.$state) : '-'),
            TextEntry::make('overall_rating')->label(Lang::t('fields.rating'))->placeholder('-'),
            TextEntry::make('message')->label(Lang::t('fields.message'))->placeholder('-')->columnSpanFull(),
            TextEntry::make('thread')->label(Lang::t('fields.replies'))->columnSpanFull()
                ->state(fn (FeedbackSubmission $r): string => $r->replies->map(fn ($x) => ($x->author?->name ?? Lang::t('feedback.reply_roles.'.($x->author_role ?? 'admin'))).': '.$x->message)->implode("\n") ?: '-'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label(Lang::t('fields.received_at'))->dateTime()->sortable(),
                TextColumn::make('submitted')->label(Lang::t('fields.submitted_by'))->state(fn (FeedbackSubmission $r): string => $r->submitterName()),
                TextColumn::make('about')->label(Lang::t('fields.about'))->state(fn (FeedbackSubmission $r): string => $r->subjectLabel()),
                TextColumn::make('category')->label(Lang::t('fields.category'))->placeholder('-')
                    ->formatStateUsing(fn (?string $state): string => $state ? Lang::t('feedback.category.'.$state) : '-'),
                TextColumn::make('overall_rating')->label(Lang::t('fields.rating'))->placeholder('-'),
                TextColumn::make('status')->label(Lang::t('fields.status'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Lang::t('feedback.status.'.$state))
                    ->color(fn (?string $state): string => FeedbackSubmission::STATUS_COLORS[$state] ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')->label(Lang::t('fields.status'))
                    ->options(fn (): array => collect(FeedbackSubmission::STATUSES)->mapWithKeys(fn ($s) => [$s => Lang::t('feedback.status.'.$s)])->all()),
                SelectFilter::make('category')->label(Lang::t('fields.category'))
                    ->options(fn (): array => collect(FeedbackSubmission::CATEGORIES)->mapWithKeys(fn ($s) => [$s => Lang::t('feedback.category.'.$s)])->all()),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('reply')->label(Lang::t('actions.reply'))->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->visible(fn (FeedbackSubmission $record): bool => $record->status !== 'resolved')
                    ->authorize(fn (): bool => P::can(P::FEEDBACK_SUBMISSIONS_REPLY))
                    ->schema([Textarea::make('message')->label(Lang::t('fields.message'))->required()->rows(3)])
                    ->action(fn (FeedbackSubmission $record, array $data) => $record->reply(auth()->id(), $data['message'], 'admin')),
                Action::make('resolve')->label(Lang::t('actions.resolve'))->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (FeedbackSubmission $record): bool => $record->status !== 'resolved')
                    ->authorize(fn (): bool => P::can(P::FEEDBACK_SUBMISSIONS_RESOLVE))
                    ->requiresConfirmation()
                    ->action(fn (FeedbackSubmission $record) => $record->resolve(auth()->id())),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageFeedbackSubmissions::route('/')];
    }
}
