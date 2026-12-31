<?php

namespace Classivo\Communication\Filament\Resources;

use BackedEnum;
use Classivo\Communication\Filament\Resources\Pages\ManageFeedbackCampaigns;
use Classivo\Communication\Models\FeedbackCampaign;
use Classivo\Communication\Models\FeedbackQuestion;
use Classivo\Communication\Support\Audience;
use Classivo\Communication\Support\Lang;
use Classivo\Hr\Models\Staff;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Feedback campaigns: a survey with questions, or an open feedback box. */
class FeedbackCampaignResource extends CommunicationResource
{
    protected static string $permissionPrefix = 'feedback.campaigns';

    protected static string $navKey = 'feedback_campaigns';

    protected static ?string $model = FeedbackCampaign::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static ?int $navigationSort = 60;

    /** @return array<string, string> */
    protected static function options(array $keys, string $group): array
    {
        return collect($keys)->mapWithKeys(fn ($k) => [$k => Lang::t($group.'.'.$k)])->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title')->label(Lang::t('fields.title'))->required()->maxLength(255)->columnSpanFull(),
            Textarea::make('description')->label(Lang::t('fields.description'))->rows(2)->columnSpanFull(),
            Select::make('type')->label(Lang::t('fields.type'))->options(fn (): array => static::options(FeedbackCampaign::TYPES, 'campaign_types'))->default('survey')->required(),
            Select::make('audience')->label(Lang::t('fields.audience'))->options(fn (): array => static::options(FeedbackCampaign::AUDIENCES, 'campaign_audiences'))->default('parents')->required()->live(),
            Select::make('class_section_id')->label(Lang::t('fields.class_section'))->searchable()
                ->options(fn (): array => Audience::classSectionOptions())
                ->visible(fn ($get): bool => $get('audience') === 'class'),
            Select::make('teacher_id')->label(Lang::t('fields.teacher'))->searchable()
                ->options(fn (): array => Staff::query()->orderBy('first_name')->get()->mapWithKeys(fn (Staff $s): array => [$s->id => $s->full_name])->all()),
            DateTimePicker::make('starts_at')->label(Lang::t('fields.starts_at'))->seconds(false),
            DateTimePicker::make('ends_at')->label(Lang::t('fields.ends_at'))->seconds(false),
            Toggle::make('allow_anonymous')->label(Lang::t('fields.allow_anonymous'))->inline(false),
            Select::make('status')->label(Lang::t('fields.status'))->options(fn (): array => static::options(FeedbackCampaign::STATUSES, 'campaign_status'))->default('draft')->required(),
            Repeater::make('questions')->label(Lang::t('fields.questions'))->relationship()->orderColumn('sort')
                ->columns(2)->columnSpanFull()->defaultItems(0)->addActionLabel(Lang::t('actions.add_question'))
                ->schema([
                    TextInput::make('label')->label(Lang::t('fields.question'))->required()->maxLength(255)->columnSpanFull(),
                    Select::make('type')->label(Lang::t('fields.type'))->options(fn (): array => static::options(FeedbackQuestion::TYPES, 'question_types'))->default('rating')->required()->live(),
                    TagsInput::make('options')->label(Lang::t('fields.options'))->visible(fn ($get): bool => $get('type') === 'choice'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(Lang::t('fields.title'))->searchable()->sortable()->weight('medium')->limit(50),
                TextColumn::make('type')->label(Lang::t('fields.type'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Lang::t('campaign_types.'.$state)),
                TextColumn::make('audience')->label(Lang::t('fields.audience'))
                    ->formatStateUsing(fn (?string $state): string => Lang::t('campaign_audiences.'.$state)),
                TextColumn::make('questions_count')->label(Lang::t('fields.questions'))->counts('questions')->badge()->color('gray'),
                TextColumn::make('submissions_count')->label(Lang::t('nav.feedback_submissions'))->counts('submissions')->badge()->color('info'),
                TextColumn::make('status')->label(Lang::t('fields.status'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Lang::t('campaign_status.'.$state))
                    ->color(fn (?string $state): string => FeedbackCampaign::STATUS_COLORS[$state] ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')->label(Lang::t('fields.status'))->options(fn (): array => static::options(FeedbackCampaign::STATUSES, 'campaign_status')),
            ])
            ->recordActions([
                Action::make('open')->label(Lang::t('actions.open'))->icon(Heroicon::OutlinedPlay)
                    ->visible(fn (FeedbackCampaign $record): bool => $record->status !== 'open')
                    ->authorize(fn (): bool => static::allowed('update'))
                    ->action(fn (FeedbackCampaign $record) => $record->update(['status' => 'open'])),
                Action::make('close')->label(Lang::t('actions.close'))->icon(Heroicon::OutlinedStop)
                    ->visible(fn (FeedbackCampaign $record): bool => $record->status === 'open')
                    ->authorize(fn (): bool => static::allowed('update'))
                    ->action(fn (FeedbackCampaign $record) => $record->update(['status' => 'closed'])),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageFeedbackCampaigns::route('/')];
    }
}
