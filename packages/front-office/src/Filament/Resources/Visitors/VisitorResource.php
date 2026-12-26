<?php

namespace Classivo\FrontOffice\Filament\Resources\Visitors;

use BackedEnum;
use Classivo\FrontOffice\Filament\Concerns\FrontOfficeNavigation;
use Classivo\FrontOffice\Filament\Resources\FrontOfficeResource as Resource;
use Classivo\FrontOffice\Filament\Resources\Visitors\Pages\ManageVisitors;
use Classivo\FrontOffice\Models\Visitor;
use Classivo\FrontOffice\Models\VisitPurpose;
use Classivo\FrontOffice\Services\VisitorNotifier;
use Classivo\FrontOffice\Support\FrontOffice;
use Classivo\FrontOffice\Support\FrontOfficePermissions;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Visitor book: gate/reception log with check-out and a "notify host" action that
 * dispatches a VisitorWaiting event.
 */
class VisitorResource extends Resource
{
    use FrontOfficeNavigation;

    protected static string $navKey = 'visitors';

    protected static string $permissionPrefix = 'front_office.visitors';

    protected static ?string $model = Visitor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        $f = fn (string $k): string => __('classivo-front-office::front-office.fields.'.$k);

        return $schema->columns(2)->components([
            TextInput::make('name')->label($f('name'))->required()->maxLength(150),
            TextInput::make('phone')->label($f('phone'))->tel()->maxLength(60),
            Select::make('visit_purpose_id')->label($f('visit_purpose_id'))
                ->options(fn () => VisitPurpose::query()->where('status', true)->orderBy('name')->pluck('name', 'id')->all()),
            TextInput::make('id_card_no')->label($f('id_card_no'))->maxLength(60),
            Select::make('meeting_with_type')->label($f('meeting_with_type'))
                ->options(FrontOffice::options('meeting_with'))->default('other')->required()->live(),
            TextInput::make('meeting_with_name')->label($f('meeting_with_name'))->maxLength(150),
            TextInput::make('meeting_with_id')->label($f('meeting_with_id'))->numeric()
                ->helperText(__('classivo-front-office::front-office.helpers.meeting_with_id'))
                ->visible(fn ($get) => in_array($get('meeting_with_type'), ['staff', 'student'], true)),
            TextInput::make('num_persons')->label($f('num_persons'))->numeric()->minValue(1)->default(1)->required(),
            DatePicker::make('date')->label($f('date'))->default(now())->required(),
            TimePicker::make('in_time')->label($f('in_time'))->seconds(false)->default(now()->format('H:i')),
            TimePicker::make('out_time')->label($f('out_time'))->seconds(false),
            FrontOffice::attachmentUpload('photo_path', 'front-office/visitors', imagesOnly: true)->label($f('photo')),
            FrontOffice::attachmentUpload('id_photo_path', 'front-office/visitors', imagesOnly: true)->label($f('id_photo')),
            Textarea::make('note')->label($f('note'))->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $f = fn (string $k): string => __('classivo-front-office::front-office.fields.'.$k);

        return $table
            ->columns([
                TextColumn::make('token_no')->label($f('token_no'))->searchable()->sortable(),
                TextColumn::make('name')->label($f('name'))->searchable()->sortable(),
                TextColumn::make('purpose.name')->label($f('visit_purpose_id'))->placeholder('-'),
                TextColumn::make('meeting_with_label')->label($f('meeting_with_name'))->placeholder('-'),
                TextColumn::make('date')->label($f('date'))->date()->sortable(),
                TextColumn::make('in_time')->label($f('in_time')),
                TextColumn::make('out_time')->label($f('out_time'))->placeholder(__('classivo-front-office::front-office.fields.inside')),
                TextColumn::make('duration')->label($f('duration'))->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('meeting_with_type')->label($f('meeting_with_type'))->options(FrontOffice::options('meeting_with')),
                Filter::make('inside')->label(__('classivo-front-office::front-office.filters.inside'))
                    ->query(fn (Builder $q) => $q->whereNull('out_time')),
            ])
            ->recordActions([
                FrontOffice::attachmentAction('visitor-photo', 'photo_path', 'photo'),
                FrontOffice::attachmentAction('visitor-id', 'id_photo_path', 'id_photo'),
                Action::make('check_out')
                    ->label(__('classivo-front-office::front-office.actions.check_out'))
                    ->icon(Heroicon::OutlinedArrowRightStartOnRectangle)
                    ->visible(fn (Visitor $r) => ! $r->isCheckedOut() && FrontOfficePermissions::can(FrontOfficePermissions::VISITOR_CHECK_OUT))
                    ->requiresConfirmation()
                    ->action(function (Visitor $record): void {
                        FrontOfficePermissions::authorize(FrontOfficePermissions::VISITOR_CHECK_OUT);
                        $record->checkOut();
                        Notification::make()->success()->title(__('classivo-front-office::front-office.notifications.checked_out'))->send();
                    }),
                Action::make('notify')
                    ->label(__('classivo-front-office::front-office.actions.notify'))
                    ->icon(Heroicon::OutlinedBell)
                    ->visible(fn (Visitor $r) => ! $r->isCheckedOut() && FrontOfficePermissions::can(FrontOfficePermissions::VISITOR_NOTIFY))
                    ->schema([Textarea::make('note')->label($f('note'))->rows(2)])
                    ->action(function (Visitor $record, array $data): void {
                        FrontOfficePermissions::authorize(FrontOfficePermissions::VISITOR_NOTIFY);
                        $recipient = app(VisitorNotifier::class)->waiting($record, $data['note'] ?? null);

                        $recipient
                            ? Notification::make()->success()->title(__('classivo-front-office::front-office.notifications.notified'))->send()
                            : Notification::make()->warning()->title(__('classivo-front-office::front-office.notifications.nobody_to_notify'))->send();
                    }),
                Action::make('print')
                    ->label(__('classivo-front-office::front-office.actions.print'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->visible(fn () => FrontOfficePermissions::can(FrontOfficePermissions::VISITOR_PRINT))
                    ->url(fn (Visitor $r) => route('classivo-front-office.print.visitor', $r))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageVisitors::route('/')];
    }
}
