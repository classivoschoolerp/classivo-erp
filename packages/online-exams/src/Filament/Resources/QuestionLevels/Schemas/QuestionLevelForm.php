<?php

namespace Classivo\OnlineExams\Filament\Resources\QuestionLevels\Schemas;

use Classivo\OnlineExams\Support\L;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class QuestionLevelForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(L::t('question_level'))->columns(2)->schema([
                TextInput::make('name')->label(L::t('level_name'))->required()->maxLength(100),
                TextInput::make('order')->label(L::t('sort_order'))->numeric()->default(0)->minValue(0),
                Toggle::make('status')->label(L::t('active'))->default(true),
            ]),
        ]);
    }
}
