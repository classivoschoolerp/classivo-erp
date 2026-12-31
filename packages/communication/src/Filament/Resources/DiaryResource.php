<?php

namespace Classivo\Communication\Filament\Resources;

use BackedEnum;
use Classivo\Communication\Filament\Resources\Pages\ManageDiaries;
use Classivo\Communication\Models\Diary;
use Classivo\Communication\Services\DiaryAudienceResolver;
use Classivo\Communication\Services\DiaryNotifier;
use Classivo\Communication\Support\Audience;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\Lang;
use Classivo\Core\Models\Subject;
use Classivo\Students\Models\Student;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * School diary: classwork notes, homework notes, remarks and circulars sent home,
 * with a parent acknowledgement tracker. A draft is visible to its author only.
 */
class DiaryResource extends CommunicationResource
{
    protected static string $permissionPrefix = 'diary';

    protected static string $navKey = 'diary';

    protected static ?string $navGroup = 'academic';

    protected static ?string $model = Diary::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('type')->label(Lang::t('fields.type'))->options(fn (): array => Diary::typeOptions())->default('classwork')->required(),
            DatePicker::make('date')->label(Lang::t('fields.date'))->default(now())->required(),
            TextInput::make('title')->label(Lang::t('fields.title'))->required()->maxLength(255)->columnSpanFull(),
            Textarea::make('content')->label(Lang::t('fields.content'))->rows(4)->columnSpanFull(),
            Select::make('class_section_id')->label(Lang::t('fields.class_section'))->searchable()
                ->options(fn (): array => Audience::classSectionOptions())
                ->helperText(Lang::t('help.diary_audience')),
            Select::make('subject_id')->label(Lang::t('fields.subject_master'))->searchable()
                ->options(fn (): array => Subject::query()->orderBy('name')->pluck('name', 'id')->all()),
            Select::make('student_id')->label(Lang::t('fields.student'))->searchable()
                ->options(fn (): array => Student::query()->where('status', 'active')->orderBy('first_name')->get()->mapWithKeys(fn (Student $s): array => [$s->id => $s->full_name.' ('.$s->admission_no.')'])->all())
                ->helperText(Lang::t('help.diary_private')),
            Toggle::make('requires_acknowledgement')->label(Lang::t('fields.requires_acknowledgement'))->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->label(Lang::t('fields.date'))->date()->sortable(),
                TextColumn::make('type')->label(Lang::t('fields.type'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Diary::typeOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => Diary::TYPE_COLORS[$state] ?? 'gray'),
                TextColumn::make('title')->label(Lang::t('fields.title'))->searchable()->weight('medium')->limit(50),
                TextColumn::make('classSection.id')->label(Lang::t('fields.class_section'))->placeholder(Lang::t('fields.whole_school'))
                    ->formatStateUsing(fn ($state, Diary $record): string => (string) $record->classSection?->name),
                IconColumn::make('published_at')->label(Lang::t('fields.published'))->boolean()
                    ->state(fn (Diary $record): bool => $record->isPublished()),
                TextColumn::make('acknowledged')->label(Lang::t('fields.acknowledged'))
                    ->state(function (Diary $record): string {
                        if (! $record->requires_acknowledgement || ! $record->isPublished()) {
                            return '-';
                        }
                        $s = app(DiaryAudienceResolver::class)->summary($record);

                        return $s['acknowledged'].' / '.$s['audience'];
                    }),
            ])
            ->filters([
                SelectFilter::make('type')->label(Lang::t('fields.type'))->options(fn (): array => Diary::typeOptions()),
            ])
            ->recordActions([
                Action::make('publish')->label(Lang::t('actions.publish'))->icon(Heroicon::OutlinedPaperAirplane)
                    ->visible(fn (Diary $record): bool => ! $record->isPublished())
                    ->authorize(fn (): bool => P::can(P::DIARY_PUBLISH))
                    ->requiresConfirmation()
                    ->action(fn (Diary $record) => $record->publish()),
                Action::make('unpublish')->label(Lang::t('actions.unpublish'))->icon(Heroicon::OutlinedEyeSlash)
                    ->visible(fn (Diary $record): bool => $record->isPublished())
                    ->authorize(fn (): bool => P::can(P::DIARY_PUBLISH))
                    ->action(fn (Diary $record) => $record->unpublish()),
                Action::make('remind')->label(Lang::t('actions.remind'))->icon(Heroicon::OutlinedBell)
                    ->visible(fn (Diary $record): bool => $record->isPublished() && $record->requires_acknowledgement)
                    ->authorize(fn (): bool => P::can(P::DIARY_REMIND))
                    ->requiresConfirmation()
                    ->action(function (Diary $record): void {
                        $n = app(DiaryNotifier::class)->remind($record)->count();

                        Notification::make()->success()->title(Lang::t('diary.reminded', ['count' => $n]))->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('date', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageDiaries::route('/')];
    }
}
