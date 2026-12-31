<?php

namespace Classivo\Communication\Filament\Resources;

use BackedEnum;
use Classivo\Communication\Filament\Resources\Pages\ManageTasks;
use Classivo\Communication\Models\Task;
use Classivo\Communication\Services\TaskService;
use Classivo\Communication\Support\CommunicationPermissions;
use Classivo\Communication\Support\Lang;
use Classivo\Hr\Models\Staff;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Work allocation: duties and tasks assigned to staff, with a checklist and per-person progress. */
class TaskResource extends CommunicationResource
{
    protected static string $permissionPrefix = 'tasks';

    protected static string $navKey = 'tasks';

    protected static ?string $navGroup = 'work';

    protected static ?string $model = Task::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title')->label(Lang::t('fields.title'))->required()->maxLength(255)->columnSpanFull(),
            Textarea::make('description')->label(Lang::t('fields.description'))->rows(3)->columnSpanFull(),
            Select::make('category')->label(Lang::t('fields.category'))->options(fn (): array => Task::categoryOptions())->default('general')->required(),
            Select::make('priority')->label(Lang::t('fields.priority'))->options(fn (): array => Task::priorityOptions())->default('medium')->required(),
            DateTimePicker::make('due_at')->label(Lang::t('fields.due_at'))->seconds(false),
            Select::make('staff_ids')->label(Lang::t('fields.assignees'))->multiple()->searchable()
                ->options(fn (): array => Staff::query()->orderBy('first_name')->get()->mapWithKeys(fn (Staff $s): array => [$s->id => $s->full_name])->all())
                ->visible(fn (): bool => static::canAssign()),
            Repeater::make('checklist')->label(Lang::t('fields.checklist'))->columnSpanFull()->defaultItems(0)
                ->addActionLabel(Lang::t('actions.add_item'))
                ->schema([TextInput::make('label')->label(Lang::t('fields.item'))->required()->maxLength(255)]),
        ]);
    }

    public static function canAssign(): bool
    {
        return CommunicationPermissions::can(CommunicationPermissions::TASKS_ASSIGN);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(Lang::t('fields.title'))->searchable()->sortable()->weight('medium')->limit(50),
                TextColumn::make('category')->label(Lang::t('fields.category'))
                    ->formatStateUsing(fn (?string $state): string => Task::categoryOptions()[$state] ?? (string) $state),
                TextColumn::make('priority')->label(Lang::t('fields.priority'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Task::priorityOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => Task::PRIORITY_COLORS[$state] ?? 'gray'),
                TextColumn::make('due_at')->label(Lang::t('fields.due_at'))->dateTime()->placeholder('-')->sortable()
                    ->color(fn (Task $record): ?string => $record->isOverdue() ? 'danger' : null),
                TextColumn::make('assignments_count')->label(Lang::t('fields.assignees'))->counts('assignments')->badge()->color('gray'),
                TextColumn::make('status')->label(Lang::t('fields.status'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Task::statusOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => Task::STATUS_COLORS[$state] ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')->label(Lang::t('fields.status'))->options(fn (): array => Task::statusOptions()),
                SelectFilter::make('priority')->label(Lang::t('fields.priority'))->options(fn (): array => Task::priorityOptions()),
            ])
            ->recordActions([
                Action::make('cancel')->label(Lang::t('actions.cancel'))->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->visible(fn (Task $record): bool => ! in_array($record->status, ['completed', 'cancelled'], true))
                    ->authorize(fn (): bool => static::allowed('update'))
                    ->requiresConfirmation()
                    ->action(fn (Task $record) => $record->cancel()),
                EditAction::make()
                    ->mutateRecordDataUsing(fn (array $data, Task $record): array => $data + [
                        'staff_ids' => $record->assignments()->pluck('staff_id')->all(),
                        'checklist' => $record->checklistItems()->pluck('label')->map(fn ($label): array => ['label' => $label])->all(),
                    ])
                    ->using(fn (Model $record, array $data): Model => app(TaskService::class)->update($record, static::guardAssign($data))),
                DeleteAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    /** Without the assign permission the assignee list is never touched. @param array<string, mixed> $data */
    public static function guardAssign(array $data): array
    {
        if (! static::canAssign()) {
            unset($data['staff_ids']);
        }

        return $data;
    }

    public static function getPages(): array
    {
        return ['index' => ManageTasks::route('/')];
    }
}
