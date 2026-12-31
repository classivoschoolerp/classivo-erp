<?php

namespace Classivo\Communication\Filament\Resources;

use BackedEnum;
use Classivo\Communication\Filament\Resources\Pages\ManageHomeworks;
use Classivo\Communication\Models\Homework;
use Classivo\Communication\Support\Audience;
use Classivo\Communication\Support\Lang;
use Classivo\Core\Models\Subject;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Homework: assigned to a class section; creating it fans out a pending submission per student. */
class HomeworkResource extends CommunicationResource
{
    protected static string $permissionPrefix = 'homework';

    protected static string $navKey = 'homework';

    protected static ?string $navGroup = 'academic';

    protected static ?string $model = Homework::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static ?int $navigationSort = 11;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title')->label(Lang::t('fields.title'))->required()->maxLength(255)->columnSpanFull(),
            Select::make('class_section_id')->label(Lang::t('fields.class_section'))->required()->searchable()
                ->options(fn (): array => Audience::classSectionOptions()),
            Select::make('subject_id')->label(Lang::t('fields.subject_master'))->required()->searchable()
                ->options(fn (): array => Subject::query()->orderBy('name')->pluck('name', 'id')->all()),
            DatePicker::make('homework_date')->label(Lang::t('fields.homework_date'))->default(now())->required(),
            DatePicker::make('submission_date')->label(Lang::t('fields.submission_date'))->required()->afterOrEqual('homework_date'),
            TextInput::make('max_marks')->label(Lang::t('fields.max_marks'))->numeric()->minValue(0),
            Select::make('status')->label(Lang::t('fields.status'))->options(fn (): array => Homework::statusOptions())->default('published')->required(),
            Textarea::make('description')->label(Lang::t('fields.description'))->rows(4)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('homework_date')->label(Lang::t('fields.homework_date'))->date()->sortable(),
                TextColumn::make('title')->label(Lang::t('fields.title'))->searchable()->weight('medium')->limit(50),
                TextColumn::make('classSection.id')->label(Lang::t('fields.class_section'))
                    ->formatStateUsing(fn ($state, Homework $record): string => (string) $record->classSection?->name),
                TextColumn::make('subject.name')->label(Lang::t('fields.subject_master')),
                TextColumn::make('submission_date')->label(Lang::t('fields.submission_date'))->date()->sortable(),
                TextColumn::make('submissions_count')->label(Lang::t('fields.handed_in'))->badge()->color('info')
                    ->state(fn (Homework $record): string => $record->submissions()->where('status', '!=', 'pending')->count().' / '.$record->submissions()->count()),
                TextColumn::make('status')->label(Lang::t('fields.status'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Homework::statusOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => match ($state) {
                        'published' => 'success', 'closed' => 'gray', default => 'warning',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')->label(Lang::t('fields.status'))->options(fn (): array => Homework::statusOptions()),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('homework_date', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageHomeworks::route('/')];
    }
}
