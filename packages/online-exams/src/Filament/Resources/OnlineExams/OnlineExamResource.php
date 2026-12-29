<?php

namespace Classivo\OnlineExams\Filament\Resources\OnlineExams;

use BackedEnum;
use Classivo\Core\Filament\Concerns\AuthorizesThroughCanMethods;
use Classivo\OnlineExams\Filament\Resources\OnlineExams\Pages\CreateOnlineExam;
use Classivo\OnlineExams\Filament\Resources\OnlineExams\Pages\EditOnlineExam;
use Classivo\OnlineExams\Filament\Resources\OnlineExams\Pages\ListOnlineExams;
use Classivo\OnlineExams\Filament\Resources\OnlineExams\RelationManagers\QuestionsRelationManager;
use Classivo\OnlineExams\Filament\Resources\OnlineExams\Schemas\OnlineExamForm;
use Classivo\OnlineExams\Filament\Resources\OnlineExams\Tables\OnlineExamTable;
use Classivo\OnlineExams\Models\OnlineExam as OnlineExamModel;
use Classivo\OnlineExams\Support\GatedResource;
use Classivo\OnlineExams\Support\L;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class OnlineExamResource extends Resource
{
    use AuthorizesThroughCanMethods;
    use GatedResource;

    protected static ?string $model = OnlineExamModel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedComputerDesktop;

    protected static ?int $navigationSort = 13;

    protected static function abilityKey(): string
    {
        return 'manage_exams';
    }

    public static function getNavigationGroup(): ?string
    {
        return L::t('nav_group');
    }

    public static function getNavigationLabel(): string
    {
        return L::t('nav_online_exams');
    }

    public static function getModelLabel(): string
    {
        return L::t('online_exam');
    }

    public static function getPluralModelLabel(): string
    {
        return L::t('nav_online_exams');
    }

    public static function form(Schema $schema): Schema
    {
        return OnlineExamForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OnlineExamTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [QuestionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOnlineExams::route('/'),
            'create' => CreateOnlineExam::route('/create'),
            'edit' => EditOnlineExam::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
