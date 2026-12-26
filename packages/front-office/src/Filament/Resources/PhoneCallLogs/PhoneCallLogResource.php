<?php

namespace Classivo\FrontOffice\Filament\Resources\PhoneCallLogs;

use BackedEnum;
use Classivo\FrontOffice\Filament\Concerns\FrontOfficeNavigation;
use Classivo\FrontOffice\Filament\Resources\FrontOfficeResource as Resource;
use Classivo\FrontOffice\Filament\Resources\PhoneCallLogs\Pages\ManagePhoneCallLogs;
use Classivo\FrontOffice\Models\PhoneCallLog;
use Classivo\FrontOffice\Support\FrontOffice;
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

/**
 * Phone call log: incoming and outgoing calls with an optional follow-up date.
 */
class PhoneCallLogResource extends Resource
{
    use FrontOfficeNavigation;

    protected static string $navKey = 'phone_calls';

    protected static string $permissionPrefix = 'front_office.phone_calls';

    protected static ?string $model = PhoneCallLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static ?int $navigationSort = 40;

    public static function form(Schema $schema): Schema
    {
        $f = fn (string $k): string => __('classivo-front-office::front-office.fields.'.$k);

        return $schema->columns(2)->components([
            TextInput::make('name')->label($f('name'))->required()->maxLength(150),
            TextInput::make('phone')->label($f('phone'))->tel()->maxLength(60),
            DatePicker::make('date')->label($f('date'))->default(now())->required(),
            Select::make('call_type')->label($f('call_type'))->options(FrontOffice::options('call_type'))->default('incoming')->required(),
            DatePicker::make('next_follow_up_date')->label($f('next_follow_up_date')),
            TextInput::make('duration')->label($f('duration'))->maxLength(30),
            Textarea::make('description')->label($f('description'))->rows(2)->columnSpanFull(),
            Textarea::make('note')->label($f('note'))->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $f = fn (string $k): string => __('classivo-front-office::front-office.fields.'.$k);

        return $table
            ->columns([
                TextColumn::make('name')->label($f('name'))->searchable()->sortable(),
                TextColumn::make('phone')->label($f('phone'))->searchable(),
                TextColumn::make('date')->label($f('date'))->date()->sortable(),
                TextColumn::make('call_type')->label($f('call_type'))->badge()
                    ->formatStateUsing(fn (string $state) => FrontOffice::label('call_type', $state)),
                TextColumn::make('duration')->label($f('duration'))->placeholder('-'),
                TextColumn::make('next_follow_up_date')->label($f('next_follow_up_date'))->date()->placeholder('-'),
            ])
            ->filters([SelectFilter::make('call_type')->label($f('call_type'))->options(FrontOffice::options('call_type'))])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('date', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManagePhoneCallLogs::route('/')];
    }
}
