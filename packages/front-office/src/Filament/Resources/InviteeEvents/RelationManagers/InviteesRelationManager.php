<?php

namespace Classivo\FrontOffice\Filament\Resources\InviteeEvents\RelationManagers;

use Classivo\FrontOffice\Models\Invitee;
use Classivo\FrontOffice\Services\InviteeImportService;
use Classivo\FrontOffice\Support\FrontOffice;
use Classivo\FrontOffice\Support\FrontOfficePermissions;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Guest list of an invitee event: RSVP status, headcount, public RSVP link and gate check-in.
 */
class InviteesRelationManager extends RelationManager
{
    protected static string $relationship = 'invitees';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('classivo-front-office::front-office.sections.invitees');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return FrontOfficePermissions::can('front_office.invitee_events.view');
    }

    public function form(Schema $schema): Schema
    {
        $f = fn (string $k): string => __('classivo-front-office::front-office.fields.'.$k);

        return $schema->columns(2)->components([
            TextInput::make('name')->label($f('name'))->required()->maxLength(150),
            Select::make('category')->label($f('category'))->options(FrontOffice::options('invitee_category'))->default('other')->required(),
            TextInput::make('phone')->label($f('phone'))->tel()->maxLength(60),
            TextInput::make('email')->label($f('email'))->email()->maxLength(150),
            TextInput::make('guest_count')->label($f('guest_count'))->numeric()->minValue(0)->default(0),
            Select::make('invited_via')->label($f('invited_via'))->options(FrontOffice::options('invited_via')),
            Textarea::make('note')->label($f('note'))->rows(2)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        $f = fn (string $k): string => __('classivo-front-office::front-office.fields.'.$k);
        $manage = fn () => FrontOfficePermissions::can(FrontOfficePermissions::INVITEES_MANAGE);
        $checkIn = fn () => FrontOfficePermissions::can(FrontOfficePermissions::INVITEES_CHECK_IN);

        return $table
            ->columns([
                TextColumn::make('name')->label($f('name'))->searchable()->sortable(),
                TextColumn::make('category')->label($f('category'))
                    ->formatStateUsing(fn (string $state) => FrontOffice::label('invitee_category', $state)),
                TextColumn::make('guest_count')->label($f('guest_count')),
                TextColumn::make('rsvp_status')->label($f('rsvp_status'))->badge()
                    ->formatStateUsing(fn (string $state) => FrontOffice::label('rsvp', $state))
                    ->color(fn (string $state) => Invitee::RSVP_COLORS[$state] ?? 'gray'),
                TextColumn::make('rsvp_headcount')->label($f('rsvp_headcount'))->placeholder('-'),
                TextColumn::make('checked_in_at')->label($f('checked_in_at'))->dateTime()->placeholder('-'),
            ])
            ->filters([SelectFilter::make('rsvp_status')->label($f('rsvp_status'))->options(FrontOffice::options('rsvp'))])
            ->headerActions([
                CreateAction::make()->visible($manage)->authorize($manage),
                Action::make('bulk_add')
                    ->label(__('classivo-front-office::front-office.actions.bulk_add'))
                    ->icon('heroicon-o-user-plus')
                    ->visible(fn () => FrontOfficePermissions::can(FrontOfficePermissions::INVITEES_BULK_ADD)
                        && app(InviteeImportService::class)->availableSources() !== [])
                    ->schema([
                        Select::make('source')->label(__('classivo-front-office::front-office.fields.source'))->required()
                            ->options(fn () => collect(app(InviteeImportService::class)->availableSources())
                                ->mapWithKeys(fn (string $s) => [$s => FrontOffice::label('invitee_source', $s)])->all()),
                    ])
                    ->action(function (array $data): void {
                        FrontOfficePermissions::authorize(FrontOfficePermissions::INVITEES_BULK_ADD);
                        $result = app(InviteeImportService::class)->addFromSource($this->getOwnerRecord(), $data['source']);
                        Notification::make()->success()
                            ->title(__('classivo-front-office::front-office.notifications.bulk_added', $result))->send();
                    }),
            ])
            ->recordActions([
                Action::make('rsvp_link')
                    ->label(__('classivo-front-office::front-office.actions.rsvp_link'))
                    ->icon('heroicon-o-link')
                    ->visible($manage)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('classivo-front-office::front-office.actions.close'))
                    ->modalContent(fn (Invitee $record) => view('classivo-front-office::rsvp-link', ['url' => $record->rsvpUrl()])),
                Action::make('check_in')
                    ->label(__('classivo-front-office::front-office.actions.check_in'))
                    ->icon('heroicon-o-check-badge')
                    ->visible(fn (Invitee $r) => ! $r->isCheckedIn() && $checkIn())
                    ->action(function (Invitee $record) use ($checkIn): void {
                        abort_unless($checkIn(), 403);
                        $record->checkIn();
                        Notification::make()->success()->title(__('classivo-front-office::front-office.notifications.checked_in'))->send();
                    }),
                EditAction::make()->visible($manage)->authorize($manage),
                DeleteAction::make()->visible($manage)->authorize($manage),
            ]);
    }
}
