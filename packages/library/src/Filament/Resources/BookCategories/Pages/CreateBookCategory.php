<?php

namespace Classivo\Library\Filament\Resources\BookCategories\Pages;

use Classivo\Library\Filament\Resources\BookCategories\BookCategoryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBookCategory extends CreateRecord
{
    protected static string $resource = BookCategoryResource::class;
}
