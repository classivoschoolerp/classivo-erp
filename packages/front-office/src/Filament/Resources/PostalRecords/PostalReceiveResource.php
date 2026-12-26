<?php

namespace Classivo\FrontOffice\Filament\Resources\PostalRecords;

use Classivo\FrontOffice\Filament\Resources\PostalRecords\Pages\ManagePostalReceives;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class PostalReceiveResource extends PostalRecordResource
{
    protected static string $navKey = 'postal_receive';

    protected static string $type = 'receive';

    protected static ?int $navigationSort = 52;

    public static function getNavigationIcon(): string|\BackedEnum|Htmlable|null
    {
        return Heroicon::OutlinedInbox;
    }

    public static function getPages(): array
    {
        return ['index' => ManagePostalReceives::route('/')];
    }
}
