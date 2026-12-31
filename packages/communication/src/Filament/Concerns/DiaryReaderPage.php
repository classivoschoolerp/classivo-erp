<?php

namespace Classivo\Communication\Filament\Concerns;

use Classivo\Communication\Models\Diary;
use Classivo\Communication\Models\DiaryAcknowledgement;
use Classivo\Communication\Support\Lang;
use Classivo\Students\Models\Student;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * The diary as a student or guardian reads it: published entries addressed to
 * their child (or children), with an acknowledge action where the school asked
 * for one. Opening the acknowledge dialog or signing records a read receipt.
 */
abstract class DiaryReaderPage extends SelfServicePage
{
    /** @return array<int, int> the student ids this person reads the diary for */
    abstract protected function studentIds(): array;

    /** @return array<int, int> */
    protected function sectionIds(): array
    {
        return Student::query()->whereIn('id', $this->studentIds() ?: [0])->pluck('class_section_id')->filter()->map(fn ($v): int => (int) $v)->unique()->values()->all();
    }

    /** The student a signature is recorded for: the first of this person's children in the entry's audience. */
    protected function studentFor(Diary $diary): ?int
    {
        if ($diary->student_id !== null) {
            return in_array((int) $diary->student_id, $this->studentIds(), true) ? (int) $diary->student_id : null;
        }

        $students = Student::query()->whereIn('id', $this->studentIds() ?: [0])
            ->when($diary->class_section_id, fn ($q) => $q->where('class_section_id', $diary->class_section_id))
            ->pluck('id');

        return $students->isEmpty() ? null : (int) $students->first();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Diary::query()->visibleToStudent($this->studentIds(), $this->sectionIds())->with('subject'))
            ->columns([
                TextColumn::make('date')->label(Lang::t('fields.date'))->date()->sortable(),
                TextColumn::make('type')->label(Lang::t('fields.type'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Diary::typeOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => Diary::TYPE_COLORS[$state] ?? 'gray'),
                TextColumn::make('title')->label(Lang::t('fields.title'))->weight('medium')->wrap(),
                TextColumn::make('content')->label(Lang::t('fields.content'))->limit(120)->wrap()->placeholder('-'),
                IconColumn::make('signed')->label(Lang::t('fields.acknowledged'))->boolean()
                    ->state(fn (Diary $r): ?bool => $r->requires_acknowledgement
                        ? DiaryAcknowledgement::query()->where('diary_id', $r->id)->where('user_id', auth()->id())->whereNotNull('acknowledged_at')->exists()
                        : null),
            ])
            ->recordActions([
                Action::make('acknowledge')->label(Lang::t('actions.acknowledge'))->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (Diary $r): bool => $r->requires_acknowledgement
                        && ! DiaryAcknowledgement::query()->where('diary_id', $r->id)->where('user_id', auth()->id())->whereNotNull('acknowledged_at')->exists())
                    ->schema([Textarea::make('remark')->label(Lang::t('fields.parent_remark'))->rows(2)])
                    ->action(function (Diary $record, array $data): void {
                        // Only someone this entry is addressed to can sign it.
                        $studentId = $this->studentFor($record);
                        abort_if($studentId === null, 403);

                        DiaryAcknowledgement::query()->firstOrCreate(
                            ['diary_id' => $record->id, 'user_id' => auth()->id()],
                            ['school_id' => $record->school_id, 'branch_id' => $record->branch_id, 'student_id' => $studentId],
                        )->acknowledge($data['remark'] ?? null);

                        Notification::make()->success()->title(Lang::t('diary.acknowledged'))->send();
                    }),
            ])
            ->defaultSort('date', 'desc');
    }
}
