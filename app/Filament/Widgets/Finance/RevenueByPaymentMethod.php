<?php

namespace App\Filament\Widgets\Finance;

class RevenueByPaymentMethod extends ReportBreakdown
{
    protected function heading(): string
    {
        return __('finance.by_payment_method');
    }

    protected function columns(): array
    {
        return [
            'label' => __('finance.columns.payment_method'),
            'patient_income' => __('finance.columns.patient_income'),
            'other_income' => __('finance.columns.other_income'),
            'expenses' => __('finance.columns.expenses_amount'),
            'net' => __('finance.columns.net'),
        ];
    }

    protected function rows(): array
    {
        return $this->report()->byPaymentMethod();
    }
}
