<?php

namespace Classivo\FrontOffice\Filament\Resources\OnlineAdmissions;

use BackedEnum;
use Classivo\FrontOffice\Exceptions\FrontOfficeException;
use Classivo\FrontOffice\Filament\Concerns\FrontOfficeNavigation;
use Classivo\FrontOffice\Filament\Concerns\Pickers;
use Classivo\FrontOffice\Filament\Resources\FrontOfficeResource as Resource;
use Classivo\FrontOffice\Filament\Resources\OnlineAdmissions\Pages\ManageOnlineAdmissions;
use Classivo\FrontOffice\Models\OnlineAdmission;
use Classivo\FrontOffice\Services\OnlineAdmissionService;
use Classivo\FrontOffice\Support\FrontOffice;
use Classivo\FrontOffice\Support\FrontOfficePermissions;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Online admission applications from the public form: review, record the application
 * fee as paid (no gateway; an event fires) and convert to a student.
 */
class OnlineAdmissionResource extends Resource
{
    use FrontOfficeNavigation;

    protected static string $navKey = 'online_admissions';

    protected static string $permissionPrefix = 'front_office.online_admissions';

    protected static ?string $model = OnlineAdmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 15;

    public static function form(Schema $schema): Schema
    {
        $f = fn (string $k): string => __('classivo-front-office::front-office.fields.'.$k);

        return $schema->columns(2)->components([
            TextInput::make('first_name')->label($f('first_name'))->required()->maxLength(150),
            TextInput::make('last_name')->label($f('last_name'))->maxLength(150),
            Select::make('gender')->label($f('gender'))->options(FrontOffice::options('gender')),
            DatePicker::make('date_of_birth')->label($f('date_of_birth')),
            TextInput::make('email')->label($f('email'))->email()->maxLength(150),
            TextInput::make('phone')->label($f('phone'))->tel()->maxLength(60),
            Pickers::schoolClass(),
            TextInput::make('previous_school')->label($f('previous_school'))->maxLength(255),
            TextInput::make('guardian_name')->label($f('guardian_name'))->maxLength(150),
            TextInput::make('guardian_phone')->label($f('guardian_phone'))->tel()->maxLength(60),
            TextInput::make('application_fee')->label($f('application_fee'))->numeric()->minValue(0),
            Select::make('status')->label($f('status'))->options(FrontOffice::options('admission_status'))->default('pending')->required(),
            Textarea::make('address')->label($f('address'))->rows(2)->columnSpanFull(),
            Textarea::make('note')->label($f('note'))->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $f = fn (string $k): string => __('classivo-front-office::front-office.fields.'.$k);
        $review = fn () => FrontOfficePermissions::can(FrontOfficePermissions::ADMISSION_REVIEW);

        return $table
            ->columns([
                TextColumn::make('application_no')->label($f('application_no'))->searchable()->sortable(),
                TextColumn::make('first_name')->label($f('name'))
                    ->formatStateUsing(fn ($state, OnlineAdmission $r) => $r->fullName())->searchable(['first_name', 'last_name']),
                TextColumn::make('schoolClass.name')->label($f('class_id'))->placeholder('-'),
                TextColumn::make('guardian_phone')->label($f('guardian_phone'))->placeholder('-'),
                TextColumn::make('created_at')->label($f('received_at'))->dateTime()->sortable(),
                TextColumn::make('payment_status')->label($f('payment_status'))->badge()
                    ->formatStateUsing(fn (string $state) => FrontOffice::label('payment_status', $state))
                    ->color(fn (string $state) => $state === 'paid' ? 'success' : 'warning'),
                TextColumn::make('status')->label($f('status'))->badge()
                    ->formatStateUsing(fn (string $state) => FrontOffice::label('admission_status', $state))
                    ->color(fn (string $state) => OnlineAdmission::STATUS_COLORS[$state] ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')->label($f('status'))->options(FrontOffice::options('admission_status')),
                SelectFilter::make('payment_status')->label($f('payment_status'))->options(FrontOffice::options('payment_status')),
            ])
            ->recordActions([
                Action::make('review')
                    ->label(__('classivo-front-office::front-office.actions.review'))
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->visible(fn (OnlineAdmission $r) => ! $r->isConverted() && $review())
                    ->schema([
                        Select::make('status')->label($f('status'))
                            ->options(array_intersect_key(FrontOffice::options('admission_status'), array_flip(['pending', 'under_review', 'approved', 'rejected'])))
                            ->required()->live(),
                        Textarea::make('rejected_reason')->label($f('rejected_reason'))->rows(2)
                            ->visible(fn ($get) => $get('status') === 'rejected')->required(fn ($get) => $get('status') === 'rejected'),
                    ])
                    ->action(function (OnlineAdmission $record, array $data): void {
                        FrontOfficePermissions::authorize(FrontOfficePermissions::ADMISSION_REVIEW);
                        $record->update([
                            'status' => $data['status'],
                            'rejected_reason' => $data['status'] === 'rejected' ? $data['rejected_reason'] : null,
                            'reviewed_at' => now(),
                        ]);
                        Notification::make()->success()->title(__('classivo-front-office::front-office.notifications.reviewed'))->send();
                    }),
                Action::make('mark_paid')
                    ->label(__('classivo-front-office::front-office.actions.mark_paid'))
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->visible(fn (OnlineAdmission $r) => ! $r->isPaid() && (float) $r->application_fee > 0
                        && FrontOfficePermissions::can(FrontOfficePermissions::ADMISSION_MARK_PAID))
                    ->schema([TextInput::make('reference')->label($f('payment_reference'))->maxLength(120)])
                    ->action(function (OnlineAdmission $record, array $data): void {
                        FrontOfficePermissions::authorize(FrontOfficePermissions::ADMISSION_MARK_PAID);
                        try {
                            app(OnlineAdmissionService::class)->markPaid($record, $data['reference'] ?? null);
                            Notification::make()->success()->title(__('classivo-front-office::front-office.notifications.marked_paid'))->send();
                        } catch (FrontOfficeException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),
                Action::make('convert')
                    ->label(__('classivo-front-office::front-office.actions.convert'))
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->visible(fn (OnlineAdmission $r) => ! $r->isConverted() && $r->status === 'approved'
                        && FrontOfficePermissions::can(FrontOfficePermissions::ADMISSION_CONVERT))
                    ->requiresConfirmation()
                    ->action(function (OnlineAdmission $record): void {
                        FrontOfficePermissions::authorize(FrontOfficePermissions::ADMISSION_CONVERT);
                        try {
                            $student = app(OnlineAdmissionService::class)->convert($record);
                            Notification::make()->success()
                                ->title(__('classivo-front-office::front-office.notifications.converted', ['no' => $student->admission_no]))->send();
                        } catch (FrontOfficeException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageOnlineAdmissions::route('/')];
    }
}
