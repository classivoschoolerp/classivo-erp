<?php

namespace Classivo\Communication\Filament\Teacher\Pages;

use BackedEnum;
use Classivo\Communication\Filament\Concerns\SelfServicePage;
use Classivo\Communication\Models\ParentTeacherMeeting;
use Classivo\Communication\Support\Actor;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\Lang;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Meeting requests parents made to this teacher: confirm (optionally at another time) or decline. */
class Meetings extends SelfServicePage
{
    protected static string $navKey = 'teacher_meetings';

    protected static string $panelPermission = P::PANEL_TEACHER;

    protected static ?string $slug = 'teacher-meetings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 50;

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => ParentTeacherMeeting::query()->where('staff_id', Actor::staff()?->id ?? 0))
            ->columns([
                TextColumn::make('scheduled_at')->label(Lang::t('fields.scheduled_at'))->dateTime()->sortable(),
                TextColumn::make('student.first_name')->label(Lang::t('fields.student'))
                    ->formatStateUsing(fn ($state, ParentTeacherMeeting $r): string => (string) $r->student?->full_name),
                TextColumn::make('note')->label(Lang::t('fields.note'))->limit(60)->placeholder('-')->wrap(),
                TextColumn::make('status')->label(Lang::t('fields.status'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Lang::t('ptm_status.'.$state))
                    ->color(fn (?string $state): string => ParentTeacherMeeting::STATUS_COLORS[$state] ?? 'gray'),
            ])
            ->recordActions([
                Action::make('confirm')->label(Lang::t('actions.confirm'))->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (ParentTeacherMeeting $r): bool => $r->status === 'requested')
                    ->authorize(fn (): bool => P::can(P::PTM_RESPOND))
                    ->schema([
                        DateTimePicker::make('scheduled_at')->label(Lang::t('fields.scheduled_at'))->seconds(false),
                        Textarea::make('note')->label(Lang::t('fields.response_note'))->rows(2),
                    ])
                    ->fillForm(fn (ParentTeacherMeeting $r): array => ['scheduled_at' => $r->scheduled_at])
                    ->action(fn (ParentTeacherMeeting $r, array $data) => $r->confirm(auth()->id(), $data['note'] ?? null, $data['scheduled_at'] ?? null)),
                Action::make('decline')->label(Lang::t('actions.decline'))->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->visible(fn (ParentTeacherMeeting $r): bool => $r->status === 'requested')
                    ->authorize(fn (): bool => P::can(P::PTM_RESPOND))
                    ->schema([Textarea::make('note')->label(Lang::t('fields.response_note'))->rows(2)->required()])
                    ->action(fn (ParentTeacherMeeting $r, array $data) => $r->decline(auth()->id(), $data['note'])),
            ])
            ->defaultSort('scheduled_at', 'desc');
    }
}
