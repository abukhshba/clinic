<?php

namespace App\Filament\Widgets\Finance;

use App\Models\User;
use App\Services\FinancialReport;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * The daily closing per doctor. Reception sees what was collected (to close the cash drawer);
 * admins also see each doctor's share of other income and expenses and the final net.
 */
class DailyClosingTable extends ReportBreakdown
{
    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->managesFrontDesk();
    }

    protected function heading(): string
    {
        return __('finance.daily_closing_for', ['date' => $this->closingDay()->translatedFormat('l j F Y')]);
    }

    protected function columns(): array
    {
        $columns = [
            'label' => __('finance.columns.doctor'),
            'patients' => __('finance.columns.patients'),
            'cash' => __('finance.columns.cash'),
            'transfer' => __('finance.columns.transfer'),
            'refunds' => __('finance.columns.refunds'),
            'collected' => __('finance.columns.collected'),
        ];

        if (auth()->user()?->isAdmin()) {
            $columns += [
                'other_income' => __('finance.columns.other_income'),
                'expenses' => __('finance.columns.expenses_amount'),
                'net' => __('finance.columns.net'),
            ];
        }

        return $columns;
    }

    protected function rows(): array
    {
        return FinancialReport::forDay($this->closingDay())->closingByDoctor();
    }

    protected function closingDay(): CarbonInterface
    {
        $date = $this->pageFilters['date'] ?? null;

        return filled($date) ? Carbon::parse($date) : today();
    }
}
