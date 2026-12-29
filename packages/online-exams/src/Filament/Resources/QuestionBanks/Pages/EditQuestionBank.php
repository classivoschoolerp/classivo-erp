<?php

namespace Classivo\OnlineExams\Filament\Resources\QuestionBanks\Pages;

use Classivo\OnlineExams\Filament\Resources\QuestionBanks\QuestionBankResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditQuestionBank extends EditRecord
{
    protected static string $resource = QuestionBankResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
