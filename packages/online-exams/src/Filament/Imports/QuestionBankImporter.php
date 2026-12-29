<?php

namespace Classivo\OnlineExams\Filament\Imports;

use Classivo\Core\Models\Subject;
use Classivo\OnlineExams\Models\QuestionBank;
use Classivo\OnlineExams\Models\QuestionGroup;
use Classivo\OnlineExams\Models\QuestionLevel;
use Classivo\OnlineExams\Support\L;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;

/**
 * CSV import for the question bank (needs the Filament import tables in the host app).
 * Subject, group and level are matched by name (groups and levels are created when missing).
 * Choice options come as a pipe-delimited `options` column with 1-based `correct_options`
 * (for example "2|4"); fill-blank / numeric use `correct_answer`.
 */
class QuestionBankImporter extends Importer
{
    protected static ?string $model = QuestionBank::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('question_text')->requiredMapping()->rules(['required', 'string'])->example('What is 2 + 2?'),
            ImportColumn::make('type')->rules(['nullable', 'string'])->example('mcq_single'),
            ImportColumn::make('subject')->fillRecordUsing(fn () => null)->example('Mathematics'),
            ImportColumn::make('group')->fillRecordUsing(fn () => null)->example('Arithmetic'),
            ImportColumn::make('level')->fillRecordUsing(fn () => null)->example('Easy'),
            ImportColumn::make('marks')->numeric()->rules(['nullable', 'numeric', 'min:0'])->example('1'),
            ImportColumn::make('negative_marks')->numeric()->rules(['nullable', 'numeric', 'min:0'])->example('0.25'),
            ImportColumn::make('correct_answer')->rules(['nullable', 'string'])->example('4'),
            ImportColumn::make('options')->fillRecordUsing(fn () => null)->example('2|3|4|5'),
            ImportColumn::make('correct_options')->fillRecordUsing(fn () => null)->example('3'),
        ];
    }

    public function resolveRecord(): QuestionBank
    {
        return new QuestionBank;
    }

    public function beforeSave(): void
    {
        $type = trim((string) ($this->data['type'] ?? ''));
        $this->record->type = array_key_exists($type, QuestionBank::TYPES) ? $type : 'mcq_single';
        $this->record->created_by ??= auth()->id();

        if (($name = trim((string) ($this->data['subject'] ?? ''))) !== '') {
            $this->record->subject_id = Subject::query()->where('name', $name)->value('id');
        }

        if (($name = trim((string) ($this->data['group'] ?? ''))) !== '') {
            $this->record->question_group_id = QuestionGroup::firstOrCreate(['name' => $name], ['status' => true])->id;
        }

        if (($name = trim((string) ($this->data['level'] ?? ''))) !== '') {
            $this->record->question_level_id = QuestionLevel::firstOrCreate(['name' => $name], ['status' => true])->id;
        }

        $this->record->marks ??= 1;
        $this->record->negative_marks ??= 0;
    }

    public function afterSave(): void
    {
        if (! in_array($this->record->type, QuestionBank::OPTION_TYPES, true)) {
            return;
        }

        $raw = trim((string) ($this->data['options'] ?? ''));

        if ($raw === '') {
            return;
        }

        $options = array_values(array_filter(array_map('trim', explode('|', $raw)), fn ($v) => $v !== ''));
        $correct = collect(explode('|', (string) ($this->data['correct_options'] ?? '')))
            ->map(fn ($v): int => (int) trim($v))
            ->filter()
            ->all();

        $this->record->options()->delete();

        foreach ($options as $index => $text) {
            $this->record->options()->create([
                'option_text' => $text,
                'is_correct' => in_array($index + 1, $correct, true),
                'order' => $index,
            ]);
        }
    }

    public function getJobConnection(): ?string
    {
        return 'sync';
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = L::t('import_done', ['count' => number_format($import->successful_rows)]);

        if ($failed = $import->getFailedRowsCount()) {
            $body .= ' '.L::t('import_failed', ['count' => number_format($failed)]);
        }

        return $body;
    }
}
