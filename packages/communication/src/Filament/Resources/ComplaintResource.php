<?php

namespace Classivo\Communication\Filament\Resources;

use BackedEnum;
use Classivo\Communication\Filament\Resources\Pages\ManageComplaints;
use Classivo\Communication\Models\Complaint;
use Classivo\Communication\Models\ComplaintType;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\Lang;
use Classivo\Hr\Models\Staff;
use Filament\Actions\Action;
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

/** Complaint register: log, assign, resolve or dismiss. */
class ComplaintResource extends CommunicationResource
{
    protected static string $permissionPrefix = 'complaints';

    protected static string $navKey = 'complaints';

    protected static ?string $model = Complaint::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?int $navigationSort = 70;

    /** @return array<int, string> */
    protected static function staffOptions(): array
    {
        return Staff::query()->orderBy('first_name')->get()->mapWithKeys(fn (Staff $s): array => [$s->id => $s->full_name])->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('complaint_type_id')->label(Lang::t('fields.complaint_type'))
                ->options(fn (): array => ComplaintType::query()->where('status', true)->orderBy('name')->pluck('name', 'id')->all())->searchable(),
            DatePicker::make('date')->label(Lang::t('fields.date'))->default(now())->required(),
            TextInput::make('complain_by')->label(Lang::t('fields.complain_by'))->maxLength(255),
            TextInput::make('phone')->label(Lang::t('fields.phone'))->tel()->maxLength(30),
            Textarea::make('description')->label(Lang::t('fields.description'))->rows(3)->columnSpanFull(),
            Select::make('assigned_to')->label(Lang::t('fields.assigned_to'))->options(fn (): array => static::staffOptions())->searchable(),
            Textarea::make('action_taken')->label(Lang::t('fields.action_taken'))->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('complaint_no')->label(Lang::t('fields.complaint_no'))->searchable()->sortable(),
                TextColumn::make('date')->label(Lang::t('fields.date'))->date()->sortable(),
                TextColumn::make('type.name')->label(Lang::t('fields.complaint_type'))->placeholder('-'),
                TextColumn::make('complain_by')->label(Lang::t('fields.complain_by'))->searchable()->placeholder('-'),
                TextColumn::make('assignedStaff.first_name')->label(Lang::t('fields.assigned_to'))->placeholder('-')
                    ->formatStateUsing(fn ($state, Complaint $record): string => (string) $record->assignedStaff?->full_name),
                TextColumn::make('status')->label(Lang::t('fields.status'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Complaint::statusOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => Complaint::STATUS_COLORS[$state] ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')->label(Lang::t('fields.status'))->options(fn (): array => Complaint::statusOptions()),
            ])
            ->recordActions([
                Action::make('assign')->label(Lang::t('actions.assign'))->icon(Heroicon::OutlinedUserPlus)
                    ->visible(fn (Complaint $record): bool => $record->isOpen())
                    ->authorize(fn (): bool => static::allowed('update'))
                    ->schema([
                        Select::make('staff_id')->label(Lang::t('fields.assigned_to'))->options(fn (): array => static::staffOptions())->searchable()->required(),
                    ])
                    ->action(fn (Complaint $record, array $data) => $record->assignTo((int) $data['staff_id'])),
                Action::make('resolve')->label(Lang::t('actions.resolve'))->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (Complaint $record): bool => $record->isOpen())
                    ->authorize(fn (): bool => P::can(P::COMPLAINTS_RESOLVE))
                    ->schema([
                        Textarea::make('action_taken')->label(Lang::t('fields.action_taken'))->required(),
                    ])
                    ->action(fn (Complaint $record, array $data) => $record->resolve($data['action_taken'], auth()->id())),
                Action::make('dismiss')->label(Lang::t('actions.dismiss'))->icon(Heroicon::OutlinedXCircle)->color('gray')
                    ->visible(fn (Complaint $record): bool => $record->isOpen())
                    ->authorize(fn (): bool => P::can(P::COMPLAINTS_RESOLVE))
                    ->schema([
                        Textarea::make('remark')->label(Lang::t('fields.rejection_remark'))->required(),
                    ])
                    ->action(fn (Complaint $record, array $data) => $record->dismiss($data['remark'], auth()->id())),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageComplaints::route('/')];
    }
}
