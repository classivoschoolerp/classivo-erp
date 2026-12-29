<?php

namespace Classivo\OnlineExams\Filament\Resources\QuestionLevels;

use BackedEnum;
use Classivo\Core\Filament\Concerns\AuthorizesThroughCanMethods;
use Classivo\OnlineExams\Filament\Resources\QuestionLevels\Pages\CreateQuestionLevel;
use Classivo\OnlineExams\Filament\Resources\QuestionLevels\Pages\EditQuestionLevel;
use Classivo\OnlineExams\Filament\Resources\QuestionLevels\Pages\ListQuestionLevels;
use Classivo\OnlineExams\Filament\Resources\QuestionLevels\Schemas\QuestionLevelForm;
use Classivo\OnlineExams\Filament\Resources\QuestionLevels\Tables\QuestionLevelTable;
use Classivo\OnlineExams\Models\QuestionLevel as QuestionLevelModel;
use Classivo\OnlineExams\Support\GatedResource;
use Classivo\OnlineExams\Support\L;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class QuestionLevelResource extends Resource
{
    use AuthorizesThroughCanMethods;
    use GatedResource;

    protected static ?string $model = QuestionLevelModel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 12;

    protected static function abilityKey(): string
    {
        return 'manage_questions';
    }

    public static function getNavigationGroup(): ?string
    {
        return L::t('nav_group');
    }

    public static function getNavigationLabel(): string
    {
        return L::t('nav_question_levels');
    }

    public static function getModelLabel(): string
    {
        return L::t('question_level');
    }

    public static function getPluralModelLabel(): string
    {
        return L::t('nav_question_levels');
    }

    public static function form(Schema $schema): Schema
    {
        return QuestionLevelForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return QuestionLevelTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQuestionLevels::route('/'),
            'create' => CreateQuestionLevel::route('/create'),
            'edit' => EditQuestionLevel::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
