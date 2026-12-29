<?php

namespace Classivo\OnlineExams\Filament\Resources\QuestionBanks;

use BackedEnum;
use Classivo\Core\Filament\Concerns\AuthorizesThroughCanMethods;
use Classivo\OnlineExams\Filament\Resources\QuestionBanks\Pages\CreateQuestionBank;
use Classivo\OnlineExams\Filament\Resources\QuestionBanks\Pages\EditQuestionBank;
use Classivo\OnlineExams\Filament\Resources\QuestionBanks\Pages\ListQuestionBanks;
use Classivo\OnlineExams\Filament\Resources\QuestionBanks\Schemas\QuestionBankForm;
use Classivo\OnlineExams\Filament\Resources\QuestionBanks\Tables\QuestionBankTable;
use Classivo\OnlineExams\Models\QuestionBank as QuestionBankModel;
use Classivo\OnlineExams\Support\GatedResource;
use Classivo\OnlineExams\Support\L;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class QuestionBankResource extends Resource
{
    use AuthorizesThroughCanMethods;
    use GatedResource;

    protected static ?string $model = QuestionBankModel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static ?int $navigationSort = 10;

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
        return L::t('nav_question_bank');
    }

    public static function getModelLabel(): string
    {
        return L::t('question');
    }

    public static function getPluralModelLabel(): string
    {
        return L::t('nav_question_bank');
    }

    public static function form(Schema $schema): Schema
    {
        return QuestionBankForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return QuestionBankTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQuestionBanks::route('/'),
            'create' => CreateQuestionBank::route('/create'),
            'edit' => EditQuestionBank::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
