<?php

namespace Classivo\Communication\Filament\Resources;

use BackedEnum;
use Classivo\Communication\Filament\Resources\Pages\ManageNotices;
use Classivo\Communication\Models\Notice;
use Classivo\Communication\Services\CommunicationService;
use Classivo\Communication\Support\Audience;
use Classivo\Communication\Support\Lang;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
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

/** Notice board: rich notices with an audience, a publish window and a priority. */
class NoticeResource extends CommunicationResource
{
    protected static string $permissionPrefix = 'communication.notices';

    protected static string $navKey = 'notices';

    protected static ?string $model = Notice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title')->label(Lang::t('fields.title'))->required()->maxLength(255)->columnSpanFull(),
            Textarea::make('body')->label(Lang::t('fields.body'))->rows(5)->columnSpanFull(),
            Select::make('priority')->label(Lang::t('fields.priority'))->options(fn (): array => Notice::priorityOptions())->default('normal')->required(),
            Toggle::make('is_published')->label(Lang::t('fields.published'))->default(false)->inline(false),
            CheckboxList::make('audience.roles')->label(Lang::t('fields.visible_to'))
                ->options(fn (): array => Audience::roleOptions())->columns(3)
                ->helperText(Lang::t('help.audience_empty_everyone'))->columnSpanFull(),
            Select::make('audience.class_section_ids')->label(Lang::t('fields.class_sections'))
                ->multiple()->searchable()->options(fn (): array => Audience::classSectionOptions())
                ->helperText(Lang::t('help.sections_empty_all'))->columnSpanFull(),
            DateTimePicker::make('publish_at')->label(Lang::t('fields.publish_at'))->seconds(false),
            DateTimePicker::make('expires_at')->label(Lang::t('fields.expires_at'))->seconds(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(Lang::t('fields.title'))->searchable()->sortable()->weight('medium')->limit(60),
                TextColumn::make('priority')->label(Lang::t('fields.priority'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Notice::priorityOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => match ($state) {
                        'urgent' => 'danger', 'important' => 'warning', default => 'gray',
                    }),
                IconColumn::make('is_published')->label(Lang::t('fields.published'))->boolean(),
                TextColumn::make('publish_at')->label(Lang::t('fields.publish_at'))->dateTime()->placeholder('-')->sortable(),
                TextColumn::make('expires_at')->label(Lang::t('fields.expires_at'))->dateTime()->placeholder('-')->toggleable(),
                TextColumn::make('announced_at')->label(Lang::t('fields.announced_at'))->dateTime()->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('priority')->label(Lang::t('fields.priority'))->options(fn (): array => Notice::priorityOptions()),
            ])
            ->recordActions([
                Action::make('publish')->label(Lang::t('actions.publish'))->icon(Heroicon::OutlinedPaperAirplane)
                    ->visible(fn (Notice $record): bool => ! $record->is_published)
                    ->authorize(fn (): bool => static::allowed('update'))
                    ->requiresConfirmation()
                    ->action(function (Notice $record): void {
                        $record->update(['is_published' => true]);
                        app(CommunicationService::class)->dispatchNotice($record);
                    }),
                Action::make('unpublish')->label(Lang::t('actions.unpublish'))->icon(Heroicon::OutlinedEyeSlash)
                    ->visible(fn (Notice $record): bool => (bool) $record->is_published)
                    ->authorize(fn (): bool => static::allowed('update'))
                    ->action(fn (Notice $record) => $record->update(['is_published' => false])),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageNotices::route('/')];
    }
}
