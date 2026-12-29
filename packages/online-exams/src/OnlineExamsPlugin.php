<?php

namespace Classivo\OnlineExams;

use Classivo\OnlineExams\Filament\Pages\OnlineExamResults;
use Classivo\OnlineExams\Filament\Resources\OnlineExams\OnlineExamResource;
use Classivo\OnlineExams\Filament\Resources\QuestionBanks\QuestionBankResource;
use Classivo\OnlineExams\Filament\Resources\QuestionGroups\QuestionGroupResource;
use Classivo\OnlineExams\Filament\Resources\QuestionLevels\QuestionLevelResource;
use Filament\Contracts\Plugin;
use Filament\Panel;

/** Admin / teacher panel: question bank, online exams and results. */
class OnlineExamsPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'classivo-online-exams';
    }

    public function register(Panel $panel): void
    {
        $panel
            ->resources([
                QuestionBankResource::class,
                QuestionGroupResource::class,
                QuestionLevelResource::class,
                OnlineExamResource::class,
            ])
            ->pages([
                OnlineExamResults::class,
            ]);
    }

    public function boot(Panel $panel): void {}
}
