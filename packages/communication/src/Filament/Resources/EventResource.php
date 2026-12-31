<?php

namespace Classivo\Communication\Filament\Resources;

use BackedEnum;
use Classivo\Communication\Filament\Resources\Pages\ManageEvents;
use Classivo\Communication\Models\Event;
use Classivo\Communication\Support\Audience;
use Classivo\Communication\Support\Lang;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Academic calendar: events, holidays, exams and meetings. */
class EventResource extends CommunicationResource
{
    protected static string $permissionPrefix = 'communication.events';

    protected static string $navKey = 'events';

    protected static ?string $model = Event::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title')->label(Lang::t('fields.title'))->required()->maxLength(255)->columnSpanFull(),
            Select::make('type')->label(Lang::t('fields.type'))->options(fn (): array => Event::typeOptions())->default('event')->required(),
            TextInput::make('venue')->label(Lang::t('fields.venue'))->maxLength(255),
            DatePicker::make('start_date')->label(Lang::t('fields.start_date'))->required(),
            DatePicker::make('end_date')->label(Lang::t('fields.end_date'))->afterOrEqual('start_date'),
            ColorPicker::make('color')->label(Lang::t('fields.color')),
            Toggle::make('all_day')->label(Lang::t('fields.all_day'))->default(true)->inline(false),
            Toggle::make('is_public')->label(Lang::t('fields.is_public'))->inline(false),
            Textarea::make('description')->label(Lang::t('fields.description'))->rows(3)->columnSpanFull(),
            CheckboxList::make('audience.roles')->label(Lang::t('fields.visible_to'))
                ->options(fn (): array => Audience::roleOptions())->columns(3)
                ->helperText(Lang::t('help.audience_empty_everyone'))->columnSpanFull(),
            Select::make('audience.class_section_ids')->label(Lang::t('fields.class_sections'))
                ->multiple()->searchable()->options(fn (): array => Audience::classSectionOptions())
                ->helperText(Lang::t('help.sections_empty_all'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(Lang::t('fields.title'))->searchable()->sortable()->weight('medium'),
                TextColumn::make('type')->label(Lang::t('fields.type'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Event::typeOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => $state === 'holiday' ? 'success' : 'gray'),
                TextColumn::make('start_date')->label(Lang::t('fields.start_date'))->date()->sortable(),
                TextColumn::make('end_date')->label(Lang::t('fields.end_date'))->date()->placeholder('-'),
                TextColumn::make('venue')->label(Lang::t('fields.venue'))->placeholder('-')->toggleable(),
                IconColumn::make('is_public')->label(Lang::t('fields.is_public'))->boolean()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('type')->label(Lang::t('fields.type'))->options(fn (): array => Event::typeOptions()),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('start_date', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageEvents::route('/')];
    }
}
