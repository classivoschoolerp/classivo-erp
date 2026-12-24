<?php

namespace Classivo\Library\Filament\Resources\LibraryMembers;

use BackedEnum;
use Classivo\Library\Filament\Concerns\LibraryNavigation;
use Classivo\Library\Filament\Resources\LibraryMembers\Pages\CreateLibraryMember;
use Classivo\Library\Filament\Resources\LibraryMembers\Pages\EditLibraryMember;
use Classivo\Library\Filament\Resources\LibraryMembers\Pages\ListLibraryMembers;
use Classivo\Library\Filament\Resources\LibraryMembers\Schemas\LibraryMemberForm;
use Classivo\Library\Filament\Resources\LibraryMembers\Tables\LibraryMembersTable;
use Classivo\Library\Filament\Resources\LibraryResource as Resource;
use Classivo\Library\Models\LibraryMember;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * LibraryMemberResource (spec §16 "Add Library Member") — borrowers (students or
 * staff) with a library card.
 */
class LibraryMemberResource extends Resource
{
    use LibraryNavigation;

    protected static string $navKey = 'members';

    protected static string $permissionPrefix = 'library.members';

    protected static ?string $model = LibraryMember::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?int $navigationSort = 92;

    public static function form(Schema $schema): Schema
    {
        return LibraryMemberForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LibraryMembersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLibraryMembers::route('/'),
            'create' => CreateLibraryMember::route('/create'),
            'edit' => EditLibraryMember::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
