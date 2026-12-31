<?php

namespace Classivo\Communication\Filament\Guardian\Pages;

use BackedEnum;
use Classivo\Communication\Filament\Concerns\SelfServicePage;
use Classivo\Communication\Models\HomeworkSubmission;
use Classivo\Communication\Support\Actor;
use Classivo\Communication\Support\CommunicationPermissions as P;
use Classivo\Communication\Support\Lang;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Homework of the guardian's children, read only: due dates, hand-in status, marks and remarks. */
class ChildHomework extends SelfServicePage
{
    protected static string $navKey = 'guardian_homework';

    protected static string $panelPermission = P::PANEL_GUARDIAN;

    protected static ?string $slug = 'guardian-homework';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static ?int $navigationSort = 20;

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => HomeworkSubmission::query()
                ->whereIn('student_id', Actor::children()->pluck('id')->all() ?: [0])
                ->whereHas('homework', fn ($q) => $q->where('status', '!=', 'draft'))
                ->with(['homework', 'student']))
            ->columns([
                TextColumn::make('student.first_name')->label(Lang::t('fields.student'))
                    ->formatStateUsing(fn ($state, HomeworkSubmission $r): string => (string) $r->student?->full_name),
                TextColumn::make('homework.title')->label(Lang::t('fields.title'))->weight('medium')->wrap(),
                TextColumn::make('homework.subject.name')->label(Lang::t('fields.subject_master')),
                TextColumn::make('homework.submission_date')->label(Lang::t('fields.submission_date'))->date(),
                TextColumn::make('status')->label(Lang::t('fields.status'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Lang::t('submission_status.'.$state))
                    ->color(fn (?string $state): string => HomeworkSubmission::STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('marks_obtained')->label(Lang::t('fields.marks'))->placeholder('-'),
                TextColumn::make('remarks')->label(Lang::t('fields.remarks'))->placeholder('-')->limit(60)->wrap(),
            ])
            ->defaultSort('id', 'desc');
    }
}
