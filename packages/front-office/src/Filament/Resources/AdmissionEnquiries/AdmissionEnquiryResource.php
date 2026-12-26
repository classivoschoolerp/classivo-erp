<?php

namespace Classivo\FrontOffice\Filament\Resources\AdmissionEnquiries;

use BackedEnum;
use Classivo\FrontOffice\Filament\Concerns\FrontOfficeNavigation;
use Classivo\FrontOffice\Filament\Concerns\Pickers;
use Classivo\FrontOffice\Filament\Resources\AdmissionEnquiries\Pages\CreateAdmissionEnquiry;
use Classivo\FrontOffice\Filament\Resources\AdmissionEnquiries\Pages\EditAdmissionEnquiry;
use Classivo\FrontOffice\Filament\Resources\AdmissionEnquiries\Pages\ListAdmissionEnquiries;
use Classivo\FrontOffice\Filament\Resources\AdmissionEnquiries\RelationManagers\FollowupsRelationManager;
use Classivo\FrontOffice\Filament\Resources\FrontOfficeResource as Resource;
use Classivo\FrontOffice\Models\AdmissionEnquiry;
use Classivo\FrontOffice\Models\EnquiryReference;
use Classivo\FrontOffice\Models\EnquirySource;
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
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Admission enquiries: prospective-admission leads with follow-ups, an assigned
 * counsellor and a won / lost pipeline.
 */
class AdmissionEnquiryResource extends Resource
{
    use FrontOfficeNavigation;

    protected static string $navKey = 'enquiries';

    protected static string $permissionPrefix = 'front_office.enquiries';

    protected static ?string $model = AdmissionEnquiry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        $f = fn (string $k): string => __('classivo-front-office::front-office.fields.'.$k);

        return $schema->components([
            Section::make(__('classivo-front-office::front-office.sections.enquiry'))->columns(2)->schema([
                TextInput::make('name')->label($f('name'))->required()->maxLength(150),
                TextInput::make('phone')->label($f('phone'))->tel()->required()->maxLength(60),
                TextInput::make('email')->label($f('email'))->email()->maxLength(150),
                DatePicker::make('enquiry_date')->label($f('enquiry_date'))->default(now())->required(),
                Pickers::schoolClass(),
                TextInput::make('number_of_children')->label($f('number_of_children'))->numeric()->minValue(1)->maxValue(20),
                Select::make('source_id')->label($f('source_id'))
                    ->options(fn () => EnquirySource::query()->where('status', true)->orderBy('name')->pluck('name', 'id')->all()),
                Select::make('reference_id')->label($f('reference_id'))
                    ->options(fn () => EnquiryReference::query()->where('status', true)->orderBy('name')->pluck('name', 'id')->all()),
                Pickers::staff('assigned_to'),
                DatePicker::make('next_follow_up_date')->label($f('next_follow_up_date')),
                Select::make('status')->label($f('status'))->options(FrontOffice::options('enquiry_status'))->default('active')->required(),
                Textarea::make('address')->label($f('address'))->rows(2)->columnSpanFull(),
                Textarea::make('description')->label($f('description'))->rows(2)->columnSpanFull(),
                Textarea::make('note')->label($f('note'))->rows(2)->columnSpanFull(),
                FrontOffice::attachmentUpload('attachment_path', 'front-office/enquiries')->label($f('attachment'))->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $f = fn (string $k): string => __('classivo-front-office::front-office.fields.'.$k);

        return $table
            ->columns([
                TextColumn::make('enquiry_no')->label($f('enquiry_no'))->searchable()->sortable(),
                TextColumn::make('name')->label($f('name'))->searchable()->sortable(),
                TextColumn::make('phone')->label($f('phone'))->searchable(),
                TextColumn::make('schoolClass.name')->label($f('class_id'))->placeholder('-'),
                TextColumn::make('source.name')->label($f('source_id'))->placeholder('-'),
                TextColumn::make('enquiry_date')->label($f('enquiry_date'))->date()->sortable(),
                TextColumn::make('next_follow_up_date')->label($f('next_follow_up_date'))->date()->sortable()
                    ->color(fn (AdmissionEnquiry $r) => $r->isOverdue() ? 'danger' : null)->placeholder('-'),
                TextColumn::make('status')->label($f('status'))->badge()
                    ->formatStateUsing(fn (string $state) => FrontOffice::label('enquiry_status', $state))
                    ->color(fn (string $state) => AdmissionEnquiry::STATUS_COLORS[$state] ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')->label($f('status'))->options(FrontOffice::options('enquiry_status')),
                SelectFilter::make('source_id')->label($f('source_id'))
                    ->options(fn () => EnquirySource::query()->orderBy('name')->pluck('name', 'id')->all()),
                Filter::make('overdue')->label(__('classivo-front-office::front-office.filters.overdue'))
                    ->query(fn (Builder $q) => $q->overdueFollowUp()),
            ])
            ->recordActions([
                FrontOffice::attachmentAction('enquiry'),
                Action::make('change_status')
                    ->label(__('classivo-front-office::front-office.actions.change_status'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->visible(fn () => FrontOfficePermissions::can(FrontOfficePermissions::ENQUIRY_CHANGE_STATUS))
                    ->schema([Select::make('status')->label($f('status'))->options(FrontOffice::options('enquiry_status'))->required()])
                    ->action(function (AdmissionEnquiry $record, array $data): void {
                        FrontOfficePermissions::authorize(FrontOfficePermissions::ENQUIRY_CHANGE_STATUS);
                        $record->update(['status' => $data['status']]);
                        Notification::make()->success()->title(__('classivo-front-office::front-office.notifications.status_changed'))->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('enquiry_date', 'desc');
    }

    public static function getRelations(): array
    {
        return [FollowupsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdmissionEnquiries::route('/'),
            'create' => CreateAdmissionEnquiry::route('/create'),
            'edit' => EditAdmissionEnquiry::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
