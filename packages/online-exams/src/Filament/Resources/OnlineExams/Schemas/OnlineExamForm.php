<?php

namespace Classivo\OnlineExams\Filament\Resources\OnlineExams\Schemas;

use Classivo\Core\Models\SchoolClass;
use Classivo\Core\Models\Section as ClassSectionName;
use Classivo\Core\Models\Subject;
use Classivo\OnlineExams\Support\L;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** total_marks is derived from the attached questions, not entered here. */
class OnlineExamForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(L::t('exam'))->columns(2)->schema([
                TextInput::make('title')->label(L::t('exam_title'))->required()->maxLength(200)->columnSpanFull(),
                Select::make('class_id')->label(L::t('class'))
                    ->options(fn (): array => SchoolClass::query()->orderBy('numeric_order')->pluck('name', 'id')->all())
                    ->searchable()->preload(),
                Select::make('section_id')->label(L::t('section_optional'))
                    ->options(fn (): array => ClassSectionName::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()->preload(),
                Select::make('subject_id')->label(L::t('subject_optional'))
                    ->options(fn (): array => Subject::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()->preload(),
                Radio::make('selection_mode')->label(L::t('selection_mode'))
                    ->options(['manual' => L::t('mode_manual'), 'random' => L::t('mode_random')])
                    ->default('manual')->inline()->inlineLabel(false),
            ]),

            Section::make(L::t('schedule_marks'))->columns(2)->schema([
                DateTimePicker::make('start_at')->label(L::t('start_at'))->seconds(false),
                DateTimePicker::make('end_at')->label(L::t('end_at'))->seconds(false)->after('start_at'),
                TextInput::make('duration_minutes')->label(L::t('duration_minutes'))->numeric()->default(60)->minValue(1)->required(),
                TextInput::make('attempts_allowed')->label(L::t('attempts_allowed'))->numeric()->default(1)->minValue(1)->required(),
                TextInput::make('pass_marks')->label(L::t('pass_marks'))->numeric()->default(0)->minValue(0),
                TextInput::make('exam_fee')->label(L::t('exam_fee'))->numeric()->minValue(0)->helperText(L::t('exam_fee_help')),
            ]),

            Section::make(L::t('options'))->columns(2)->schema([
                Toggle::make('negative_marking')->label(L::t('negative_marking')),
                Toggle::make('shuffle_questions')->label(L::t('shuffle_questions')),
                Toggle::make('shuffle_options')->label(L::t('shuffle_options')),
                Toggle::make('show_result_immediately')->label(L::t('show_result_immediately'))->default(true),
                Toggle::make('show_correct_answers')->label(L::t('show_correct_answers'))->default(true),
                Toggle::make('status')->label(L::t('open_to_students'))->default(true),
            ]),

            Section::make(L::t('instructions'))->collapsed()->schema([
                RichEditor::make('instructions')->label(L::t('exam_instructions'))->columnSpanFull(),
            ]),
        ]);
    }
}
