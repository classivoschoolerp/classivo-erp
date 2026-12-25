<?php

namespace Classivo\Transport\Filament\Pages;

use BackedEnum;
use Classivo\Core\Support\Preset;
use Classivo\Students\Models\Student;
use Classivo\Transport\Exceptions\VehicleCapacityExceededException;
use Classivo\Transport\Filament\Concerns\HasTransportNavigation;
use Classivo\Transport\Models\Route;
use Classivo\Transport\Models\StudentTransport;
use Classivo\Transport\Models\Vehicle;
use Classivo\Transport\Services\TransportAssignmentService;
use Classivo\Transport\Support\L;
use Classivo\Transport\Support\TransportPermissions;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section as FormSection;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * Assign Student Transport. Pick a student, route, pickup stoppage and vehicle; the
 * fare auto-fills from the route_stoppages fare and the assignment is written by
 * {@see TransportAssignmentService}, which dispatches TransportAssigned for the
 * fees package to pick up.
 *
 * This is the single-student flow; a class/section bulk grid is a possible follow-up.
 *
 * @property-read Schema $form
 */
class AssignStudentTransport extends Page implements HasForms
{
    use HasTransportNavigation, InteractsWithForms;

    protected static string $navKey = 'assign_student_transport';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static ?int $navigationSort = 5;

    protected string $view = 'transport::pages.assign-student-transport';

    public static function canAccess(): bool
    {
        return TransportPermissions::allows(TransportPermissions::ASSIGN_STUDENT);
    }

    public function getTitle(): string
    {
        return __('transport::transport.nav.assign_student_transport');
    }

    /** @var array<string, mixed> | null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'status' => 'active',
            'start_date' => now()->toDateString(),
            // Deep-linkable from the students table "Assign Transport" row-action.
            'student_id' => request()->integer('student') ?: null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                FormSection::make(L::t('sections.assign_student'))
                    ->columns(3)
                    ->schema([
                        Select::make('student_id')->label(L::f('student_id'))

                            ->options(fn (): array => Student::query()
                                ->orderBy('admission_no')
                                ->limit(1000)
                                ->get()
                                ->mapWithKeys(fn (Student $s): array => [$s->id => $s->admission_no.' — '.$s->full_name])
                                ->all())
                            ->searchable()
                            ->required()
                            ->columnSpan(3),
                        Select::make('route_id')->label(L::f('route_id'))

                            ->options(fn (): array => Route::query()->where('status', true)->orderBy('title')->pluck('title', 'id')->all())
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('stoppage_id', null))
                            ->required(),
                        Select::make('stoppage_id')->label(L::f('stoppage_id'))

                            ->options(fn (Get $get): array => $get('route_id')
                                ? Route::find($get('route_id'))?->stoppages()->orderBy('name')->pluck('name', 'stoppages.id')->all() ?? []
                                : [])
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(function (Get $get, Set $set): void {
                                $fare = app(TransportAssignmentService::class)
                                    ->resolveFare((int) $get('route_id'), $get('stoppage_id') ? (int) $get('stoppage_id') : null);
                                $set('fare', $fare);
                            }),
                        Select::make('vehicle_id')->label(L::f('vehicle_id'))

                            ->options(fn (): array => Vehicle::query()->where('status', true)->orderBy('vehicle_number')->pluck('vehicle_number', 'id')->all())
                            ->searchable(),
                        TextInput::make('fare')->label(L::f('fare'))->numeric()->minValue(0)->prefix(Preset::get('currency_symbol', '₹'))->helperText(L::t('fare_help')),
                        DatePicker::make('start_date')->label(L::f('start_date')),
                        DatePicker::make('end_date')->label(L::f('end_date')),
                        Select::make('status')->label(L::f('assignment_status'))->options(L::options('statuses', StudentTransport::STATUSES))->default('active')->required(),
                        Actions::make([
                            Action::make('assign')->label(L::t('actions.assign'))

                                ->icon(Heroicon::OutlinedTruck)
                                ->color('primary')
                                ->action(fn () => $this->assign()),
                        ])->columnSpan(3),
                    ]),
            ])
            ->statePath('data');
    }

    public function assign(): void
    {
        abort_unless(static::canAccess(), 403);

        $data = $this->form->getState();

        $student = Student::find($data['student_id'] ?? null);

        if (! $student || empty($data['route_id'])) {
            Notification::make()->warning()->title(__('transport::transport.notify.choose_student_route'))->send();

            return;
        }

        try {
            app(TransportAssignmentService::class)->assign($student, [
                'route_id' => (int) $data['route_id'],
                'stoppage_id' => $data['stoppage_id'] ?? null,
                'vehicle_id' => $data['vehicle_id'] ?? null,
                'fare' => $data['fare'] ?? null,
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'status' => $data['status'] ?? 'active',
            ]);
        } catch (VehicleCapacityExceededException $e) {
            // A full vehicle is reported rather than raised.
            Notification::make()->danger()->title(__('transport::transport.notify.assignment_rejected'))->body($e->getMessage())->send();

            return;
        }

        Notification::make()->success()->title(__('transport::transport.notify.student_assigned', ['name' => $student->full_name]))->send();
    }

    /** Recent active transport assignments for the on-page table. */
    public function recentAssignments(): Collection
    {
        return StudentTransport::query()
            ->with(['student', 'route', 'stoppage', 'vehicle'])
            ->where('status', 'active')
            ->latest('id')
            ->limit(25)
            ->get();
    }
}
