<?php

namespace Classivo\Library\Filament\Resources\BookFines\Pages;

use Classivo\Library\Filament\Resources\BookFines\BookFineResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBookFines extends ListRecords
{
    protected static string $resource = BookFineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
