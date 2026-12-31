<?php

namespace Classivo\Communication\Filament\Teacher\Pages;

use BackedEnum;
use Classivo\Communication\Filament\Concerns\SelfServicePage;
use Classivo\Communication\Models\Task;
use Classivo\Communication\Models\TaskAssignment;
use Classivo\Communication\Support\Actor;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\Lang;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** The duties assigned to the signed-in staff member: start, submit and complete them. */
class MyTasks extends SelfServicePage
{
    protected static string $navKey = 'my_tasks';

    protected static string $panelPermission = P::PANEL_TEACHER;

    protected static ?string $slug = 'my-tasks';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 30;

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => TaskAssignment::query()->where('staff_id', Actor::staff()?->id ?? 0)->with('task'))
            ->columns([
                TextColumn::make('task.title')->label(Lang::t('fields.title'))->weight('medium')->wrap(),
                TextColumn::make('task.priority')->label(Lang::t('fields.priority'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Task::priorityOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => Task::PRIORITY_COLORS[$state] ?? 'gray'),
                TextColumn::make('task.due_at')->label(Lang::t('fields.due_at'))->dateTime()->placeholder('-')
                    ->color(fn (TaskAssignment $r): ?string => $r->task?->isOverdue() && $r->status !== 'completed' ? 'danger' : null),
                TextColumn::make('status')->label(Lang::t('fields.status'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Lang::t('assignment_status.'.$state))
                    ->color(fn (?string $state): string => TaskAssignment::STATUS_COLORS[$state] ?? 'gray'),
            ])
            ->recordActions([
                Action::make('start')->label(Lang::t('actions.start'))->icon(Heroicon::OutlinedPlay)
                    ->visible(fn (TaskAssignment $r): bool => $r->status === 'assigned')
                    ->action(fn (TaskAssignment $r) => $r->updateStatus('in_progress')),
                Action::make('submit')->label(Lang::t('actions.submit_work'))->icon(Heroicon::OutlinedPaperAirplane)
                    ->visible(fn (TaskAssignment $r): bool => in_array($r->status, ['assigned', 'in_progress'], true))
                    ->schema([Textarea::make('remarks')->label(Lang::t('fields.remarks'))->rows(2)])
                    ->action(fn (TaskAssignment $r, array $data) => $r->updateStatus('submitted', $data['remarks'] ?? null)),
                Action::make('done')->label(Lang::t('actions.mark_done'))->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (TaskAssignment $r): bool => $r->status !== 'completed')
                    ->requiresConfirmation()
                    ->action(fn (TaskAssignment $r) => $r->markDone()),
            ])
            ->defaultSort('id', 'desc');
    }
}
