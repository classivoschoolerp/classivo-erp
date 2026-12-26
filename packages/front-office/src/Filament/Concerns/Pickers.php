<?php

namespace Classivo\FrontOffice\Filament\Concerns;

use Classivo\Core\Models\SchoolClass;
use Classivo\FrontOffice\Support\FrontOffice;
use Filament\Forms\Components\Select;

/**
 * Form selects for records that live in sibling packages (students, staff, classes).
 */
class Pickers
{
    public static function student(string $name = 'student_id'): Select
    {
        $model = FrontOffice::studentModel();

        return Select::make($name)
            ->label(__('classivo-front-office::front-office.fields.student_id'))
            ->searchable()
            ->getSearchResultsUsing(fn (string $search): array => $model::query()
                ->where(fn ($q) => $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('admission_no', 'like', "%{$search}%"))
                ->limit(30)->get()
                ->mapWithKeys(fn ($s) => [$s->getKey() => $s->full_name.' ('.$s->admission_no.')'])->all())
            ->getOptionLabelUsing(fn ($value): ?string => ($s = $model::query()->find($value))
                ? $s->full_name.' ('.$s->admission_no.')' : null);
    }

    public static function staff(string $name): Select
    {
        $model = FrontOffice::staffModel();

        return Select::make($name)
            ->label(__('classivo-front-office::front-office.fields.'.$name))
            ->searchable()
            ->visible(FrontOffice::staffAvailable())
            ->getSearchResultsUsing(fn (string $search): array => FrontOffice::staffAvailable()
                ? $model::query()
                    ->where(fn ($q) => $q->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"))
                    ->limit(30)->get()->mapWithKeys(fn ($s) => [$s->getKey() => $s->full_name])->all()
                : [])
            ->getOptionLabelUsing(fn ($value): ?string => FrontOffice::staffAvailable()
                ? $model::query()->find($value)?->full_name : null);
    }

    public static function schoolClass(): Select
    {
        return Select::make('class_id')
            ->label(__('classivo-front-office::front-office.fields.class_id'))
            ->options(fn (): array => SchoolClass::query()->orderBy('id')->pluck('name', 'id')->all())
            ->searchable();
    }
}
