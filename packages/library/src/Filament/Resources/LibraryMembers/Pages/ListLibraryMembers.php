<?php

namespace Classivo\Library\Filament\Resources\LibraryMembers\Pages;

use Classivo\Library\Filament\Resources\LibraryMembers\LibraryMemberResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLibraryMembers extends ListRecords
{
    protected static string $resource = LibraryMemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
