<?php

namespace App\Filament\Widgets\Finance;

class RevenueByService extends ReportBreakdown
{
    protected function heading(): string
    {
        return __('finance.by_service');
    }

    protected function columns(): array
    {
        return [
            'label' => __('finance.columns.service'),
            'count' => __('finance.columns.patients'),
            'total' => __('finance.columns.total'),
        ];
    }

    protected function rows(): array
    {
        return $this->report()->byService();
    }
}
