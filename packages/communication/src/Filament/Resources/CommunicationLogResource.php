<?php

namespace Classivo\Communication\Filament\Resources;

use BackedEnum;
use Classivo\Communication\Filament\Resources\Pages\ManageCommunicationLogs;
use Classivo\Communication\Models\CommunicationLog;
use Classivo\Communication\Models\NotificationSetting;
use Classivo\Communication\Support\CommunicationPermissions;
use Classivo\Communication\Support\Lang;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * The audit trail: one row per recipient per outbound message. A row sent
 * through the log driver reads "Logged (not sent)", never a bare "Sent".
 */
class CommunicationLogResource extends CommunicationResource
{
    protected static string $permissionPrefix = 'communication.logs';

    protected static string $navKey = 'logs';

    protected static ?string $model = CommunicationLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 40;

    protected static function permissionFor(string $action): ?string
    {
        return match ($action) {
            'viewAny', 'view' => CommunicationPermissions::LOGS_VIEW,
            'delete', 'deleteAny' => CommunicationPermissions::LOGS_DELETE,
            default => null,
        };
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextEntry::make('channel')->label(Lang::t('fields.channel'))->formatStateUsing(fn (?string $state): string => Lang::t('channels.'.$state)),
            TextEntry::make('status')->label(Lang::t('fields.status'))->badge()
                ->state(fn (CommunicationLog $record): string => $record->statusLabel())
                ->color(fn (CommunicationLog $record): string => $record->statusColor()),
            TextEntry::make('recipient_name')->label(Lang::t('fields.recipient'))->placeholder('-'),
            TextEntry::make('recipient_address')->label(Lang::t('fields.address'))->placeholder('-'),
            TextEntry::make('subject')->label(Lang::t('fields.subject'))->placeholder('-')->columnSpanFull(),
            TextEntry::make('message')->label(Lang::t('fields.body'))->columnSpanFull(),
            TextEntry::make('gateway')->label(Lang::t('fields.gateway'))->placeholder('-'),
            TextEntry::make('gateway_response')->label(Lang::t('fields.gateway_response'))->placeholder('-'),
            TextEntry::make('sent_at')->label(Lang::t('fields.sent_at'))->dateTime()->placeholder('-'),
            TextEntry::make('credits')->label(Lang::t('fields.credits')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sent_at')->label(Lang::t('fields.sent_at'))->dateTime()->sortable(),
                TextColumn::make('channel')->label(Lang::t('fields.channel'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Lang::t('channels.'.$state)),
                TextColumn::make('event')->label(Lang::t('fields.trigger_event'))->placeholder('-')
                    ->formatStateUsing(fn (?string $state): string => NotificationSetting::eventOptions()[$state] ?? (string) $state),
                TextColumn::make('recipient_name')->label(Lang::t('fields.recipient'))->searchable()->placeholder('-'),
                TextColumn::make('recipient_address')->label(Lang::t('fields.address'))->searchable()->placeholder('-')->toggleable(),
                TextColumn::make('subject')->label(Lang::t('fields.subject'))->limit(40)->placeholder('-')->toggleable(),
                TextColumn::make('status')->label(Lang::t('fields.status'))->badge()
                    ->formatStateUsing(fn ($state, CommunicationLog $record): string => $record->statusLabel())
                    ->color(fn ($state, CommunicationLog $record): string => $record->statusColor()),
            ])
            ->filters([
                SelectFilter::make('channel')->label(Lang::t('fields.channel'))
                    ->options(fn (): array => collect(CommunicationLog::CHANNELS)->mapWithKeys(fn ($c) => [$c => Lang::t('channels.'.$c)])->all()),
                SelectFilter::make('status')->label(Lang::t('fields.status'))
                    ->options(fn (): array => collect(CommunicationLog::STATUSES)->mapWithKeys(fn ($s) => [$s => Lang::t('log_status.'.$s)])->all()),
            ])
            ->recordActions([ViewAction::make(), DeleteAction::make()])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageCommunicationLogs::route('/')];
    }
}
