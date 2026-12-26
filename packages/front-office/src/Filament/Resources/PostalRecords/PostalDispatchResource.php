<?php

namespace Classivo\FrontOffice\Filament\Resources\PostalRecords;

use Classivo\FrontOffice\Filament\Resources\PostalRecords\Pages\ManagePostalDispatches;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class PostalDispatchResource extends PostalRecordResource
{
    protected static string $navKey = 'postal_dispatch';

    protected static string $type = 'dispatch';

    protected static ?int $navigationSort = 51;

    public static function getNavigationIcon(): string|\BackedEnum|Htmlable|null
    {
        return Heroicon::OutlinedPaperAirplane;
    }

    public static function getPages(): array
    {
        return ['index' => ManagePostalDispatches::route('/')];
    }
}
