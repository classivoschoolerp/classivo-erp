<?php

namespace Classivo\Hostel\Filament\Resources\HostelAllocations;

use BackedEnum;
use Classivo\Hostel\Exceptions\RoomCapacityExceededException;
use Classivo\Hostel\Filament\Concerns\HostelNavigation;
use Classivo\Hostel\Filament\Resources\HostelAllocations\Pages\ManageHostelAllocations;
use Classivo\Hostel\Filament\Resources\HostelBaseResource as Resource;
use Classivo\Hostel\Models\Hostel;
use Classivo\Hostel\Models\HostelAllocation;
use Classivo\Hostel\Models\HostelRoom;
use Classivo\Hostel\Services\HostelAllocationService;
use Classivo\Hostel\Support\Hostel as HostelSupport;
use Classivo\Hostel\Support\HostelPermissions;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Student bed allocations. Records are created only through HostelAllocationService
 * (the "Allocate student" header action), never by a plain create form, so the capacity
 * check and the fee event cannot be bypassed.
 */
class HostelAllocationResource extends Resource
{
    use HostelNavigation;

    protected static string $navKey = 'allocations';

    protected static string $permissionPrefix = 'hostel.allocations';

    protected static ?string $model = HostelAllocation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static ?int $navigationSort = 40;

    /** Allocations are made with the Allocate action, not the generic create form. */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    /** Fields of the Allocate action. */
    public static function allocateForm(): array
    {
        $f = fn (string $k): string => __('classivo-hostel::hostel.fields.'.$k);
        $student = HostelSupport::studentModel();

        return [
            Select::make('student_id')->label($f('student_id'))->required()->searchable()
                ->getSearchResultsUsing(fn (string $search): array => $student::query()
                    ->where(fn ($q) => $q->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('admission_no', 'like', "%{$search}%"))
                    ->limit(30)->get()
                    ->mapWithKeys(fn ($s) => [$s->getKey() => $s->full_name.' ('.$s->admission_no.')'])->all())
                ->getOptionLabelUsing(fn ($value): ?string => ($s = $student::query()->find($value))
                    ? $s->full_name.' ('.$s->admission_no.')' : null),
            Select::make('hostel_id')->label($f('hostel_id'))->required()->live()
                ->options(fn () => Hostel::query()->where('status', true)->orderBy('name')->pluck('name', 'id')->all()),
            Select::make('room_id')->label($f('room_id'))->required()
                ->options(fn ($get) => HostelRoom::query()
                    ->where('status', true)
                    ->when($get('hostel_id'), fn ($q, $id) => $q->where('hostel_id', $id))
                    ->orderBy('room_no')->get()
                    ->mapWithKeys(fn (HostelRoom $r) => [$r->id => $r->room_no.' ('.__('classivo-hostel::hostel.free_beds', ['count' => $r->availableBeds()]).')'])
                    ->all()),
            TextInput::make('bed_no')->label($f('bed_no'))->maxLength(30),
            DatePicker::make('from_date')->label($f('from_date'))->default(now()),
            TextInput::make('fee')->label($f('fee'))->numeric()->minValue(0)->helperText(__('classivo-hostel::hostel.helpers.fee')),
        ];
    }

    public static function table(Table $table): Table
    {
        $f = fn (string $k): string => __('classivo-hostel::hostel.fields.'.$k);

        return $table
            ->columns([
                TextColumn::make('student.first_name')->label($f('student_id'))
                    ->formatStateUsing(fn ($state, HostelAllocation $r) => $r->student?->full_name)->searchable(),
                TextColumn::make('hostel.name')->label($f('hostel_id'))->sortable(),
                TextColumn::make('room.room_no')->label($f('room_id')),
                TextColumn::make('bed_no')->label($f('bed_no'))->placeholder('-'),
                TextColumn::make('from_date')->label($f('from_date'))->date()->sortable(),
                TextColumn::make('to_date')->label($f('to_date'))->date()->placeholder('-'),
                TextColumn::make('fee')->label($f('fee')),
                TextColumn::make('status')->label($f('status'))->badge()
                    ->formatStateUsing(fn (string $state) => HostelSupport::label('allocation_status', $state))
                    ->color(fn (string $state) => $state === 'active' ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')->label($f('status'))->options(HostelSupport::options('allocation_status'))->default('active'),
                SelectFilter::make('hostel_id')->label($f('hostel_id'))
                    ->options(fn () => Hostel::query()->orderBy('name')->pluck('name', 'id')->all()),
            ])
            ->recordActions([
                Action::make('vacate')
                    ->label(__('classivo-hostel::hostel.actions.vacate'))
                    ->icon(Heroicon::OutlinedArrowRightStartOnRectangle)
                    ->visible(fn (HostelAllocation $r) => $r->isActive() && HostelPermissions::can(HostelPermissions::VACATE))
                    ->requiresConfirmation()
                    ->action(function (HostelAllocation $record): void {
                        HostelPermissions::authorize(HostelPermissions::VACATE);
                        app(HostelAllocationService::class)->vacate($record);
                        Notification::make()->success()->title(__('classivo-hostel::hostel.notifications.vacated'))->send();
                    }),
                DeleteAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function allocate(array $data): void
    {
        HostelPermissions::authorize(HostelPermissions::ALLOCATE);

        $student = HostelSupport::studentModel()::query()->findOrFail($data['student_id']);

        try {
            app(HostelAllocationService::class)->allocate($student, $data);
            Notification::make()->success()->title(__('classivo-hostel::hostel.notifications.allocated'))->send();
        } catch (RoomCapacityExceededException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    public static function getPages(): array
    {
        return ['index' => ManageHostelAllocations::route('/')];
    }
}
