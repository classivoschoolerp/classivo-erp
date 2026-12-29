<?php

namespace Classivo\OnlineExams\Filament\Resources\QuestionBanks\Schemas;

use Classivo\Core\Models\Subject;
use Classivo\OnlineExams\Models\QuestionBank;
use Classivo\OnlineExams\Models\QuestionGroup;
use Classivo\OnlineExams\Models\QuestionLevel;
use Classivo\OnlineExams\Support\L;
use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * The question type drives the conditional fields: choice types show the options repeater
 * with per-option correct flags; fill-blank / numeric show a correct-answer field;
 * descriptive types show neither (graded manually).
 */
class QuestionBankForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(L::t('question'))->columns(2)->schema([
                Select::make('type')
                    ->label(L::t('question_type'))
                    ->options(QuestionBank::typeOptions())
                    ->default('mcq_single')
                    ->required()
                    ->live(),
                Select::make('subject_id')
                    ->label(L::t('subject'))
                    ->options(fn (): array => Subject::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->preload(),
                RichEditor::make('question_text')->label(L::t('question_text'))->required()->columnSpanFull(),
                Select::make('question_group_id')
                    ->label(L::t('group'))
                    ->options(fn (): array => QuestionGroup::query()->where('status', true)->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->preload(),
                Select::make('question_level_id')
                    ->label(L::t('level'))
                    ->options(fn (): array => QuestionLevel::query()->where('status', true)->orderBy('order')->pluck('name', 'id')->all())
                    ->searchable()
                    ->preload(),
                TextInput::make('marks')->label(L::t('marks'))->numeric()->default(1)->minValue(0)->required(),
                TextInput::make('negative_marks')->label(L::t('negative_marks'))->numeric()->default(0)->minValue(0),
                Toggle::make('status')->label(L::t('active'))->default(true),
            ]),

            Section::make(L::t('options'))
                ->description(L::t('options_help'))
                ->visible(fn (Get $get): bool => in_array($get('type'), QuestionBank::OPTION_TYPES, true))
                ->schema([
                    Repeater::make('options')
                        ->relationship('options')
                        ->hiddenLabel()
                        ->schema([
                            TextInput::make('option_text')->label(L::t('option'))->required()->columnSpan(3),
                            Toggle::make('is_correct')->label(L::t('correct'))->inline(false)->columnSpan(1),
                        ])
                        ->columns(4)
                        ->defaultItems(2)
                        ->minItems(2)
                        ->orderColumn('order')
                        ->addActionLabel(L::t('add_option'))
                        ->rules([
                            fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                $correct = collect((array) $value)->filter(fn ($row): bool => (bool) ($row['is_correct'] ?? false))->count();
                                $multiple = $get('type') === 'mcq_multiple';

                                if ($correct < 1 || (! $multiple && $correct > 1)) {
                                    $fail(L::t($multiple ? 'error.options_need_correct' : 'error.options_need_one_correct'));
                                }
                            },
                        ]),
                ]),

            Section::make(L::t('answer'))
                ->visible(fn (Get $get): bool => in_array($get('type'), QuestionBank::TEXT_TYPES, true))
                ->schema([
                    TextInput::make('correct_answer')
                        ->label(L::t('correct_answer'))
                        ->helperText(L::t('correct_answer_help'))
                        ->required()
                        ->numeric(fn (Get $get): bool => $get('type') === 'numeric')
                        ->columnSpanFull(),
                ]),

            Section::make(L::t('explanation'))->collapsed()->schema([
                RichEditor::make('explanation')->label(L::t('explanation_help'))->columnSpanFull(),
            ]),
        ]);
    }
}
