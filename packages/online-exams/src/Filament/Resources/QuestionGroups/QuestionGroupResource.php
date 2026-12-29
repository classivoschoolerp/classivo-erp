<?php

namespace Classivo\OnlineExams\Filament\Resources\QuestionGroups;

use BackedEnum;
use Classivo\Core\Filament\Concerns\AuthorizesThroughCanMethods;
use Classivo\OnlineExams\Filament\Resources\QuestionGroups\Pages\CreateQuestionGroup;
use Classivo\OnlineExams\Filament\Resources\QuestionGroups\Pages\EditQuestionGroup;
use Classivo\OnlineExams\Filament\Resources\QuestionGroups\Pages\ListQuestionGroups;
use Classivo\OnlineExams\Filament\Resources\QuestionGroups\Schemas\QuestionGroupForm;
use Classivo\OnlineExams\Filament\Resources\QuestionGroups\Tables\QuestionGroupTable;
use Classivo\OnlineExams\Models\QuestionGroup as QuestionGroupModel;
use Classivo\OnlineExams\Support\GatedResource;
use Classivo\OnlineExams\Support\L;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class QuestionGroupResource extends Resource
{
    use AuthorizesThroughCanMethods;
    use GatedResource;

    protected static ?string $model = QuestionGroupModel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 11;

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
        return L::t('nav_question_groups');
    }

    public static function getModelLabel(): string
    {
        return L::t('question_group');
    }

    public static function getPluralModelLabel(): string
    {
        return L::t('nav_question_groups');
    }

    public static function form(Schema $schema): Schema
    {
        return QuestionGroupForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return QuestionGroupTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQuestionGroups::route('/'),
            'create' => CreateQuestionGroup::route('/create'),
            'edit' => EditQuestionGroup::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
