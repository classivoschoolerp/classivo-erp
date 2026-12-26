<?php

namespace Classivo\FrontOffice\Filament\Resources\AdmissionEnquiries\RelationManagers;

use Classivo\FrontOffice\Support\FrontOfficePermissions;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Follow-up log of an enquiry. Saving a follow-up moves the enquiry's next follow-up date.
 */
class FollowupsRelationManager extends RelationManager
{
    protected static string $relationship = 'followups';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('classivo-front-office::front-office.sections.followups');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return FrontOfficePermissions::can('front_office.enquiries.view');
    }

    public function form(Schema $schema): Schema
    {
        $f = fn (string $k): string => __('classivo-front-office::front-office.fields.'.$k);

        return $schema->components([
            DatePicker::make('follow_up_date')->label($f('follow_up_date'))->default(now())->required(),
            DatePicker::make('next_follow_up_date')->label($f('next_follow_up_date')),
            Textarea::make('response')->label($f('response'))->rows(2),
            Textarea::make('note')->label($f('note'))->rows(2),
        ]);
    }

    public function table(Table $table): Table
    {
        $f = fn (string $k): string => __('classivo-front-office::front-office.fields.'.$k);
        $can = fn () => FrontOfficePermissions::can(FrontOfficePermissions::ENQUIRY_FOLLOWUP);

        return $table
            ->columns([
                TextColumn::make('follow_up_date')->label($f('follow_up_date'))->date()->sortable(),
                TextColumn::make('response')->label($f('response'))->limit(60)->placeholder('-'),
                TextColumn::make('next_follow_up_date')->label($f('next_follow_up_date'))->date()->placeholder('-'),
            ])
            ->headerActions([CreateAction::make()->visible($can)->authorize($can)])
            ->recordActions([
                EditAction::make()->visible($can)->authorize($can),
                DeleteAction::make()->visible($can)->authorize($can),
            ])
            ->defaultSort('follow_up_date', 'desc');
    }
}
