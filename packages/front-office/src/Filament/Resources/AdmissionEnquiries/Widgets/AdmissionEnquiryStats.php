<?php

namespace Classivo\FrontOffice\Filament\Resources\AdmissionEnquiries\Widgets;

use Classivo\FrontOffice\Models\AdmissionEnquiry;
use Classivo\FrontOffice\Support\FrontOfficePermissions;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Pipeline numbers shown above the enquiry list.
 */
class AdmissionEnquiryStats extends StatsOverviewWidget
{
    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return FrontOfficePermissions::can(FrontOfficePermissions::ENQUIRY_STATS);
    }

    /** @return array<string, int> */
    public static function figures(): array
    {
        return [
            'total' => AdmissionEnquiry::count(),
            'active' => AdmissionEnquiry::where('status', 'active')->count(),
            'overdue' => AdmissionEnquiry::overdueFollowUp()->count(),
            'won' => AdmissionEnquiry::where('status', 'won')->count(),
            'converted' => AdmissionEnquiry::whereNotNull('converted_student_id')->count(),
        ];
    }

    protected function getStats(): array
    {
        $f = static::figures();
        $t = fn (string $k): string => __('classivo-front-office::front-office.stats.'.$k);

        return [
            Stat::make($t('total'), $f['total']),
            Stat::make($t('active'), $f['active'])->color('info'),
            Stat::make($t('overdue'), $f['overdue'])->color($f['overdue'] > 0 ? 'danger' : 'success'),
            Stat::make($t('won'), $f['won'])->color('success'),
            Stat::make($t('converted'), $f['converted']),
        ];
    }
}
