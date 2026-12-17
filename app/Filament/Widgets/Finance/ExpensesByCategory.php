<?php

namespace App\Filament\Widgets\Finance;

class ExpensesByCategory extends ReportBreakdown
{
    protected function heading(): string
    {
        return __('finance.expenses_by_category');
    }

    protected function columns(): array
    {
        return [
            'label' => __('finance.columns.category'),
            'count' => __('finance.columns.expenses'),
            'total' => __('finance.columns.total'),
        ];
    }

    protected function rows(): array
    {
        return $this->report()->expensesByCategory();
    }
}
