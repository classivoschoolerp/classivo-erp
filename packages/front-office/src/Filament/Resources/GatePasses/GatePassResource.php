<?php

namespace Classivo\FrontOffice\Filament\Resources\GatePasses;

use BackedEnum;
use Classivo\FrontOffice\Filament\Concerns\FrontOfficeNavigation;
use Classivo\FrontOffice\Filament\Concerns\Pickers;
use Classivo\FrontOffice\Filament\Resources\FrontOfficeResource as Resource;
use Classivo\FrontOffice\Filament\Resources\GatePasses\Pages\ManageGatePasses;
use Classivo\FrontOffice\Models\GatePass;
use Classivo\FrontOffice\Support\FrontOffice;
use Classivo\FrontOffice\Support\FrontOfficePermissions;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Gate passes: student early-exit passes (pending -> out -> returned, or rejected).
 */
class GatePassResource extends Resource
{
    use FrontOfficeNavigation;

    protected static string $navKey = 'gate_passes';

    protected static string $permissionPrefix = 'front_office.gate_passes';

    protected static ?string $model = GatePass::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?int $navigationSort = 30;

    public static function form(Schema $schema): Schema
    {
        $f = fn (string $k): string => __('classivo-front-office::front-office.fields.'.$k);

        return $schema->columns(2)->components([
            Pickers::student()->required(),
            DatePicker::make('date')->label($f('date'))->default(now())->required(),
            TimePicker::make('out_time')->label($f('out_time'))->seconds(false),
            TimePicker::make('expected_return_time')->label($f('expected_return_time'))->seconds(false),
            TextInput::make('guardian_name')->label($f('guardian_name'))->maxLength(150),
            TextInput::make('guardian_phone')->label($f('guardian_phone'))->tel()->maxLength(60),
            Pickers::staff('approved_by'),
            Textarea::make('reason')->label($f('reason'))->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $f = fn (string $k): string => __('classivo-front-office::front-office.fields.'.$k);
        $process = fn () => FrontOfficePermissions::can(FrontOfficePermissions::GATE_PASS_PROCESS);

        return $table
            ->columns([
                TextColumn::make('pass_no')->label($f('pass_no'))->searchable()->sortable(),
                TextColumn::make('student.first_name')->label($f('student_id'))
                    ->formatStateUsing(fn ($state, GatePass $r) => $r->student?->full_name)->searchable(),
                TextColumn::make('date')->label($f('date'))->date()->sortable(),
                TextColumn::make('out_time')->label($f('out_time'))->placeholder('-'),
                TextColumn::make('expected_return_time')->label($f('expected_return_time'))->placeholder('-'),
                TextColumn::make('status')->label($f('status'))->badge()
                    ->formatStateUsing(fn (string $state) => FrontOffice::label('gate_status', $state))
                    ->color(fn (string $state) => GatePass::STATUS_COLORS[$state] ?? 'gray'),
            ])
            ->filters([SelectFilter::make('status')->label($f('status'))->options(FrontOffice::options('gate_status'))])
            ->recordActions([
                Action::make('generate')
                    ->label(__('classivo-front-office::front-office.actions.generate'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->visible(fn (GatePass $r) => $r->status === 'pending' && $process())
                    ->action(function (GatePass $record): void {
                        FrontOfficePermissions::authorize(FrontOfficePermissions::GATE_PASS_PROCESS);
                        $record->generate();
                        Notification::make()->success()->title(__('classivo-front-office::front-office.notifications.pass_generated'))->send();
                    }),
                Action::make('reject')
                    ->label(__('classivo-front-office::front-office.actions.reject'))
                    ->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->visible(fn (GatePass $r) => $r->status === 'pending' && $process())
                    ->requiresConfirmation()
                    ->action(function (GatePass $record): void {
                        FrontOfficePermissions::authorize(FrontOfficePermissions::GATE_PASS_PROCESS);
                        $record->reject();
                    }),
                Action::make('return')
                    ->label(__('classivo-front-office::front-office.actions.mark_returned'))
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->visible(fn (GatePass $r) => $r->status === 'out' && $process())
                    ->action(function (GatePass $record): void {
                        FrontOfficePermissions::authorize(FrontOfficePermissions::GATE_PASS_PROCESS);
                        $record->markReturned();
                        Notification::make()->success()->title(__('classivo-front-office::front-office.notifications.pass_returned'))->send();
                    }),
                Action::make('print')
                    ->label(__('classivo-front-office::front-office.actions.print'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->visible(fn () => FrontOfficePermissions::can(FrontOfficePermissions::GATE_PASS_PRINT))
                    ->url(fn (GatePass $r) => route('classivo-front-office.print.gate_pass', $r))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageGatePasses::route('/')];
    }
}
