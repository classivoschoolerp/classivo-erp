<?php

namespace Classivo\Communication\Filament\Concerns;

use Classivo\Communication\Models\Notice;
use Classivo\Communication\Support\Lang;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The notice board a teacher, student or guardian sees: live notices addressed to
 * their role(s) and class section(s). Subclasses name the roles and sections.
 */
abstract class NoticeBoardPage extends SelfServicePage
{
    /** @return array<int, string> audience role names this person holds */
    abstract protected function audienceRoles(): array;

    /** @return array<int, int> class sections this person belongs to or teaches */
    abstract protected function sectionIds(): array;

    protected function noticeQuery(): Builder
    {
        return Notice::query()
            ->published()
            ->visibleToAudience(array_merge($this->audienceRoles(), ['Public']), $this->sectionIds(), auth()->id() ? (int) auth()->id() : null);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => $this->noticeQuery())
            ->columns([
                TextColumn::make('publish_at')->label(Lang::t('fields.date'))->date()
                    ->state(fn (Notice $r) => $r->publish_at ?? $r->created_at)->sortable(query: fn (Builder $q, string $dir) => $q->orderBy('id', $dir)),
                TextColumn::make('title')->label(Lang::t('fields.title'))->weight('medium')->searchable()->wrap(),
                TextColumn::make('priority')->label(Lang::t('fields.priority'))->badge()
                    ->formatStateUsing(fn (?string $state): string => Notice::priorityOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => match ($state) {
                        'urgent' => 'danger', 'important' => 'warning', default => 'gray',
                    }),
                TextColumn::make('body')->label(Lang::t('fields.body'))->html()->limit(160)->wrap(),
            ])
            ->defaultSort('id', 'desc');
    }
}
