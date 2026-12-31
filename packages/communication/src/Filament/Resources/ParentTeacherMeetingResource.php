<?php

namespace Classivo\Communication\Filament\Resources;

use BackedEnum;
use Classivo\Communication\Filament\Resources\Pages\ManageParentTeacherMeetings;
use Classivo\Communication\Models\ParentTeacherMeeting;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\Lang;
use Classivo\Hr\Models\Staff;
use Classivo\Students\Models\Student;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Parent-teacher meetings: requested by a parent (or booked by staff), confirmed or declined by the teacher. */
class ParentTeacherMeetingResource extends CommunicationResource
{
    protected static string $permissionPrefix = 'ptm';

    protected static string $navKey = 'ptm';

    protected static ?string $model = ParentTeacherMeeting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 72;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('staff_id')->label(Lang::t('fields.teacher'))->required()->searchable()
                ->options(fn (): array => Staff::query()->orderBy('first_name')->get()->mapWithKeys(fn (Staff $s): array => [$s->id => $s->full_name])->all()),
            Select::make('student_id')->label(Lang::t('fields.student'))->required()->searchable()
                ->options(fn (): array => Student::query()->where('status', 'active')->orderBy('first_name')->get()->mapWithKeys(fn (Student $s): array => [$s->id => $s->full_name.' ('.$s->admission_no.')'])->all()),
            DateTimePicker::make('scheduled_at')->label(Lang::t('fields.scheduled_at'))->seconds(false)->required(),
            Textarea::make('note')->label(Lang::t('fields.note'))->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('scheduled_at')->label(Lang::t('fields.scheduled_at'))->dateTime()->sortable(),
                TextColumn::make('student.first_name')->label(Lang::t('fields.student'))
                    ->formatStateUsing(fn ($state, ParentTeacherMeeting $record): string => (string) $record->student?->full_name),
                TextColumn::make('staff.first_name')->label(Lang::t('fields.teacher'))
                    ->formatStateUsing(fn ($state, ParentTeacherMeeting $record): string => (string) $record->staff?->full_name),
                TextColumn::make('status')->label(Lang::t('fields.status'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Lang::t('ptm_status.'.$state))
                    ->color(fn (?string $state): string => ParentTeacherMeeting::STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('response_note')->label(Lang::t('fields.response_note'))->placeholder('-')->limit(40)->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(Lang::t('fields.status'))
                    ->options(fn (): array => collect(ParentTeacherMeeting::STATUSES)->mapWithKeys(fn ($s) => [$s => Lang::t('ptm_status.'.$s)])->all()),
            ])
            ->recordActions([
                Action::make('confirm')->label(Lang::t('actions.confirm'))->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (ParentTeacherMeeting $record): bool => $record->status === 'requested')
                    ->authorize(fn (): bool => P::can(P::PTM_RESPOND))
                    ->schema([
                        DateTimePicker::make('scheduled_at')->label(Lang::t('fields.scheduled_at'))->seconds(false),
                        Textarea::make('note')->label(Lang::t('fields.response_note'))->rows(2),
                    ])
                    ->fillForm(fn (ParentTeacherMeeting $record): array => ['scheduled_at' => $record->scheduled_at])
                    ->action(fn (ParentTeacherMeeting $record, array $data) => $record->confirm(auth()->id(), $data['note'] ?? null, $data['scheduled_at'] ?? null)),
                Action::make('decline')->label(Lang::t('actions.decline'))->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->visible(fn (ParentTeacherMeeting $record): bool => $record->status === 'requested')
                    ->authorize(fn (): bool => P::can(P::PTM_RESPOND))
                    ->schema([Textarea::make('note')->label(Lang::t('fields.response_note'))->rows(2)->required()])
                    ->action(fn (ParentTeacherMeeting $record, array $data) => $record->decline(auth()->id(), $data['note'])),
                DeleteAction::make(),
            ])
            ->defaultSort('scheduled_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageParentTeacherMeetings::route('/')];
    }
}
