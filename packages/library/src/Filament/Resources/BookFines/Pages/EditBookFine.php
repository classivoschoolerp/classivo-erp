<?php

namespace Classivo\Library\Filament\Resources\BookFines\Pages;

use Classivo\Library\Filament\Resources\BookFines\BookFineResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditBookFine extends EditRecord
{
    protected static string $resource = BookFineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
