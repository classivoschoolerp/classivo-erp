<?php

namespace Classivo\FrontOffice\Filament\Resources\PostalRecords;

use Classivo\Core\Filament\Concerns\AuthorizesThroughCanMethods;
use Classivo\FrontOffice\Filament\Concerns\FrontOfficeNavigation;
use Classivo\FrontOffice\Filament\Resources\FrontOfficeResource as Resource;
use Classivo\FrontOffice\Models\PostalRecord;
use Classivo\FrontOffice\Support\FrontOffice;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared base of the postal dispatch and postal receive registers. Both are backed
 * by PostalRecord and separated by its `type` column.
 */
abstract class PostalRecordResource extends Resource
{
    use AuthorizesThroughCanMethods;
    use FrontOfficeNavigation;

    protected static string $permissionPrefix = 'front_office.postal_records';

    protected static ?string $model = PostalRecord::class;

    /** dispatch | receive */
    protected static string $type;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('type', static::$type);
    }

    public static function form(Schema $schema): Schema
    {
        $f = fn (string $k): string => __('classivo-front-office::front-office.fields.'.$k);

        return $schema->columns(2)->components([
            Hidden::make('type')->default(static::$type),
            TextInput::make('title')->label($f('title'))->required()->maxLength(200),
            TextInput::make('reference_no')->label($f('reference_no'))->maxLength(100),
            DatePicker::make('date')->label($f('date'))->default(now())->required(),
            Textarea::make('address')->label($f(static::$type === 'dispatch' ? 'to_address' : 'from_address'))->rows(2)->columnSpanFull(),
            Textarea::make('note')->label($f('note'))->rows(2)->columnSpanFull(),
            FrontOffice::attachmentUpload('attachment_path', 'front-office/postal')->label($f('attachment'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $f = fn (string $k): string => __('classivo-front-office::front-office.fields.'.$k);

        return $table
            ->columns([
                TextColumn::make('reference_no')->label($f('reference_no'))->searchable()->placeholder('-'),
                TextColumn::make('title')->label($f('title'))->searchable()->sortable(),
                TextColumn::make('address')->label($f(static::$type === 'dispatch' ? 'to_address' : 'from_address'))->limit(50)->placeholder('-'),
                TextColumn::make('date')->label($f('date'))->date()->sortable(),
            ])
            ->recordActions([FrontOffice::attachmentAction('postal'), EditAction::make(), DeleteAction::make()])
            ->defaultSort('date', 'desc');
    }
}
