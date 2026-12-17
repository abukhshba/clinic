<?php

namespace App\Filament\Widgets\Finance;

use App\Services\FinancialReport;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Builds the FinancialReport for the period and doctor chosen in the reports page filters.
 */
trait ReadsReportFilters
{
    use InteractsWithPageFilters;

    protected function report(): FinancialReport
    {
        $from = $this->pageFilters['from'] ?? null;
        $until = $this->pageFilters['until'] ?? null;
        $doctorId = $this->pageFilters['doctor_id'] ?? null;

        return new FinancialReport(
            filled($from) ? $from : today()->startOfMonth(),
            filled($until) ? $until : today(),
            filled($doctorId) ? (int) $doctorId : null,
        );
    }
}
