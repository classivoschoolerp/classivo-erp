<?php

namespace Classivo\OnlineExams\Filament\Resources\QuestionGroups\Schemas;

use Classivo\OnlineExams\Support\L;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class QuestionGroupForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(L::t('question_group'))->columns(2)->schema([
                TextInput::make('name')->label(L::t('group_name'))->required()->maxLength(150),
                Toggle::make('status')->label(L::t('active'))->default(true),
                Textarea::make('description')->label(L::t('description'))->rows(2)->columnSpanFull(),
            ]),
        ]);
    }
}
