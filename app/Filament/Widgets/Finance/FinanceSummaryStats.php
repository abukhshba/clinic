<?php

namespace App\Filament\Widgets\Finance;

use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Money in, money out, net and outstanding balance for the chosen period.
 */
class FinanceSummaryStats extends StatsOverviewWidget
{
    use ReadsReportFilters;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isAdmin();
    }

    protected function getStats(): array
    {
        $report = $this->report();
        $net = $report->net();
        $refunds = $report->refunds();
        $forDoctor = $report->doctorId !== null;

        return [
            Stat::make(__('finance.patient_income'), ReportBreakdown::money($report->patientIncome()))
                ->description($refunds > 0 ? __('finance.after_refunds', ['amount' => ReportBreakdown::money($refunds)]) : __('finance.patient_income_help'))
                ->color('success'),
            Stat::make(__('finance.other_income'), ReportBreakdown::money($report->otherIncome()))
                ->description($forDoctor ? __('finance.doctor_share_help') : __('finance.other_income_help'))
                ->color('success'),
            Stat::make(__('finance.expenses'), ReportBreakdown::money($report->expenses()))
                ->description($forDoctor ? __('finance.doctor_share_help') : __('finance.expenses_help'))
                ->color('danger'),
            Stat::make(__('finance.net'), ReportBreakdown::money($net))
                ->description(__('finance.net_help'))
                ->color($net >= 0 ? 'success' : 'danger'),
            Stat::make(__('finance.outstanding'), ReportBreakdown::money($report->outstanding()))
                ->description(__('finance.outstanding_help'))
                ->color('warning'),
        ];
    }
}
