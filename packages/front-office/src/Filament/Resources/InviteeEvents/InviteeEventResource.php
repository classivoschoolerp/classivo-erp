<?php

namespace Classivo\FrontOffice\Filament\Resources\InviteeEvents;

use BackedEnum;
use Classivo\FrontOffice\Filament\Concerns\FrontOfficeNavigation;
use Classivo\FrontOffice\Filament\Resources\FrontOfficeResource as Resource;
use Classivo\FrontOffice\Filament\Resources\InviteeEvents\Pages\CreateInviteeEvent;
use Classivo\FrontOffice\Filament\Resources\InviteeEvents\Pages\EditInviteeEvent;
use Classivo\FrontOffice\Filament\Resources\InviteeEvents\Pages\ListInviteeEvents;
use Classivo\FrontOffice\Filament\Resources\InviteeEvents\RelationManagers\InviteesRelationManager;
use Classivo\FrontOffice\Models\InviteeEvent;
use Classivo\FrontOffice\Support\FrontOffice;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Invitee events: a guest list per school event with RSVP tracking and gate check-in.
 */
class InviteeEventResource extends Resource
{
    use FrontOfficeNavigation;

    protected static string $navKey = 'invitee_events';

    protected static string $permissionPrefix = 'front_office.invitee_events';

    protected static ?string $model = InviteeEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 60;

    public static function form(Schema $schema): Schema
    {
        $f = fn (string $k): string => __('classivo-front-office::front-office.fields.'.$k);

        return $schema->columns(2)->components([
            TextInput::make('title')->label($f('title'))->required()->maxLength(200)->columnSpanFull(),
            DateTimePicker::make('event_at')->label($f('event_at')),
            TextInput::make('venue')->label($f('venue'))->maxLength(200),
            DateTimePicker::make('rsvp_deadline')->label($f('rsvp_deadline')),
            Select::make('status')->label($f('status'))->options(FrontOffice::options('event_status'))->default('draft')->required(),
            Textarea::make('description')->label($f('description'))->rows(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $f = fn (string $k): string => __('classivo-front-office::front-office.fields.'.$k);

        return $table
            ->columns([
                TextColumn::make('title')->label($f('title'))->searchable()->sortable(),
                TextColumn::make('event_at')->label($f('event_at'))->dateTime()->sortable()->placeholder('-'),
                TextColumn::make('venue')->label($f('venue'))->placeholder('-'),
                TextColumn::make('invitees_count')->label($f('invitees'))->counts('invitees'),
                TextColumn::make('status')->label($f('status'))->badge()
                    ->formatStateUsing(fn (string $state) => FrontOffice::label('event_status', $state))
                    ->color(fn (string $state) => InviteeEvent::STATUS_COLORS[$state] ?? 'gray'),
            ])
            ->filters([SelectFilter::make('status')->label($f('status'))->options(FrontOffice::options('event_status'))])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('event_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [InviteesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInviteeEvents::route('/'),
            'create' => CreateInviteeEvent::route('/create'),
            'edit' => EditInviteeEvent::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
