<?php

namespace Classivo\Library\Filament\Resources\LibraryMembers\Pages;

use Classivo\Library\Filament\Resources\LibraryMembers\LibraryMemberResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditLibraryMember extends EditRecord
{
    protected static string $resource = LibraryMemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
