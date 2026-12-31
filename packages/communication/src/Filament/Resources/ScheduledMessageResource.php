<?php

namespace Classivo\Communication\Filament\Resources;

use BackedEnum;
use Classivo\Communication\Filament\Resources\Pages\ManageScheduledMessages;
use Classivo\Communication\Models\ScheduledMessage;
use Classivo\Communication\Support\Lang;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Messages queued by "Send message" for a later time. Created from the compose
 * page; here they can be reviewed and cancelled before `communication:dispatch-scheduled` sends them.
 */
class ScheduledMessageResource extends CommunicationResource
{
    protected static string $permissionPrefix = 'communication.scheduled';

    protected static string $navKey = 'scheduled';

    protected static ?string $model = ScheduledMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 41;

    protected static function permissionFor(string $action): ?string
    {
        return match ($action) {
            'viewAny', 'view' => 'communication.scheduled.view',
            'delete', 'deleteAny' => 'communication.scheduled.delete',
            default => null,
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('channel')->label(Lang::t('fields.channel'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Lang::t('channels.'.$state)),
                TextColumn::make('subject')->label(Lang::t('fields.subject'))->placeholder('-')->limit(40),
                TextColumn::make('body')->label(Lang::t('fields.body'))->limit(50),
                TextColumn::make('scheduled_at')->label(Lang::t('fields.scheduled_at'))->dateTime()->sortable(),
                TextColumn::make('status')->label(Lang::t('fields.status'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Lang::t('scheduled_status.'.$state))
                    ->color(fn (?string $state): string => match ($state) {
                        'sent' => 'success', 'failed' => 'danger', 'cancelled' => 'gray', default => 'warning',
                    }),
                TextColumn::make('dispatched_count')->label(Lang::t('fields.dispatched'))->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(Lang::t('fields.status'))
                    ->options(fn (): array => collect(ScheduledMessage::STATUSES)->mapWithKeys(fn ($s) => [$s => Lang::t('scheduled_status.'.$s)])->all()),
            ])
            ->recordActions([
                Action::make('cancel')->label(Lang::t('actions.cancel'))->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->visible(fn (ScheduledMessage $record): bool => $record->status === 'pending')
                    ->authorize(fn (): bool => static::allowed('update'))
                    ->requiresConfirmation()
                    ->action(fn (ScheduledMessage $record) => $record->update(['status' => 'cancelled'])),
                DeleteAction::make(),
            ])
            ->defaultSort('scheduled_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageScheduledMessages::route('/')];
    }
}
