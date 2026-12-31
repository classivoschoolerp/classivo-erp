<?php

namespace Classivo\Communication\Filament\Guardian\Pages;

use BackedEnum;
use Classivo\Communication\Filament\Concerns\SelfServicePage;
use Classivo\Communication\Models\ParentTeacherMeeting;
use Classivo\Communication\Support\Actor;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\Lang;
use Classivo\Core\Models\ClassTeacher;
use Classivo\Hr\Models\Staff;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Parents request a meeting with one of their child's teachers and follow the answer. */
class Meetings extends SelfServicePage
{
    protected static string $navKey = 'guardian_meetings';

    protected static string $panelPermission = P::PANEL_GUARDIAN;

    protected static ?string $slug = 'guardian-meetings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 50;

    /** @return array<int, string> teachers of the children's class sections */
    protected function teacherOptions(): array
    {
        $sections = Actor::children()->pluck('class_section_id')->filter()->all();
        $userIds = ClassTeacher::query()->whereIn('class_section_id', $sections ?: [0])->pluck('teacher_id');

        return Staff::query()->whereIn('user_id', $userIds)->orderBy('first_name')->get()
            ->mapWithKeys(fn (Staff $s): array => [$s->id => $s->full_name])->all();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => ParentTeacherMeeting::query()->where('requested_by', auth()->id()))
            ->headerActions([
                Action::make('request')->label(Lang::t('actions.request_meeting'))->icon(Heroicon::OutlinedPlus)
                    ->authorize(fn (): bool => P::can(P::PTM_REQUEST))
                    ->schema([
                        Select::make('student_id')->label(Lang::t('fields.student'))->required()
                            ->options(fn (): array => Actor::children()->mapWithKeys(fn ($s): array => [$s->id => $s->full_name])->all()),
                        Select::make('staff_id')->label(Lang::t('fields.teacher'))->required()->searchable()
                            ->options(fn (): array => $this->teacherOptions()),
                        DateTimePicker::make('scheduled_at')->label(Lang::t('fields.scheduled_at'))->seconds(false)->required()->minDate(now()),
                        Textarea::make('note')->label(Lang::t('fields.note'))->rows(2),
                    ])
                    ->action(function (array $data): void {
                        // Only for the guardian's own children.
                        abort_unless(Actor::children()->contains('id', (int) $data['student_id']), 403);

                        ParentTeacherMeeting::create($data + ['requested_by' => auth()->id(), 'status' => 'requested']);

                        Notification::make()->success()->title(Lang::t('ptm.requested'))->send();
                    }),
            ])
            ->columns([
                TextColumn::make('scheduled_at')->label(Lang::t('fields.scheduled_at'))->dateTime()->sortable(),
                TextColumn::make('student.first_name')->label(Lang::t('fields.student'))
                    ->formatStateUsing(fn ($state, ParentTeacherMeeting $r): string => (string) $r->student?->full_name),
                TextColumn::make('staff.first_name')->label(Lang::t('fields.teacher'))
                    ->formatStateUsing(fn ($state, ParentTeacherMeeting $r): string => (string) $r->staff?->full_name),
                TextColumn::make('status')->label(Lang::t('fields.status'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Lang::t('ptm_status.'.$state))
                    ->color(fn (?string $state): string => ParentTeacherMeeting::STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('response_note')->label(Lang::t('fields.response_note'))->placeholder('-')->limit(60)->wrap(),
            ])
            ->defaultSort('scheduled_at', 'desc');
    }
}
