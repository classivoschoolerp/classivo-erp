<?php

namespace Classivo\Communication\Filament\Teacher\Pages;

use BackedEnum;
use Classivo\Communication\Filament\Concerns\SelfServicePage;
use Classivo\Communication\Models\Homework as HomeworkModel;
use Classivo\Communication\Support\Actor;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\Lang;
use Classivo\Core\Models\ClassSection;
use Classivo\Core\Models\Subject;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Homework a teacher assigned to their own class sections. */
class Homework extends SelfServicePage
{
    protected static string $navKey = 'teacher_homework';

    protected static string $panelPermission = P::PANEL_TEACHER;

    protected static ?string $slug = 'teacher-homework';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static ?int $navigationSort = 20;

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => HomeworkModel::query()->where(fn ($q) => $q
                ->where('created_by', auth()->id())
                ->orWhereIn('class_section_id', Actor::teacherSectionIds() ?: [0])))
            ->headerActions([
                Action::make('assign')->label(Lang::t('actions.assign_homework'))->icon(Heroicon::OutlinedPlus)
                    ->authorize(fn (): bool => P::can('homework.create'))
                    ->schema([
                        TextInput::make('title')->label(Lang::t('fields.title'))->required()->maxLength(255),
                        Select::make('class_section_id')->label(Lang::t('fields.class_section'))->required()
                            ->options(fn (): array => ClassSection::query()->whereIn('id', Actor::teacherSectionIds() ?: [0])->with(['schoolClass', 'section'])->get()->mapWithKeys(fn (ClassSection $c): array => [$c->id => $c->name])->all()),
                        Select::make('subject_id')->label(Lang::t('fields.subject_master'))->required()
                            ->options(fn (): array => Subject::query()->orderBy('name')->pluck('name', 'id')->all()),
                        DatePicker::make('submission_date')->label(Lang::t('fields.submission_date'))->required()->afterOrEqual('today'),
                        TextInput::make('max_marks')->label(Lang::t('fields.max_marks'))->numeric()->minValue(0),
                        Textarea::make('description')->label(Lang::t('fields.description'))->rows(3),
                    ])
                    ->action(function (array $data): void {
                        // A teacher can only assign to a section they teach.
                        abort_unless(in_array((int) $data['class_section_id'], Actor::teacherSectionIds(), true), 403);

                        HomeworkModel::create($data + ['homework_date' => now()->toDateString(), 'status' => 'published']);

                        Notification::make()->success()->title(Lang::t('homework.assigned'))->send();
                    }),
            ])
            ->columns([
                TextColumn::make('homework_date')->label(Lang::t('fields.homework_date'))->date()->sortable(),
                TextColumn::make('title')->label(Lang::t('fields.title'))->searchable()->weight('medium')->limit(50),
                TextColumn::make('classSection.id')->label(Lang::t('fields.class_section'))
                    ->formatStateUsing(fn ($state, HomeworkModel $r): string => (string) $r->classSection?->name),
                TextColumn::make('subject.name')->label(Lang::t('fields.subject_master')),
                TextColumn::make('submission_date')->label(Lang::t('fields.submission_date'))->date(),
                TextColumn::make('handed_in')->label(Lang::t('fields.handed_in'))
                    ->state(fn (HomeworkModel $r): string => $r->submissions()->where('status', '!=', 'pending')->count().' / '.$r->submissions()->count()),
            ])
            ->defaultSort('id', 'desc');
    }
}
