<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasLabel
{
    case Cash = 'cash';
    case BankTransfer = 'bank_transfer';

    public function getLabel(): string
    {
        return __("queue.payment_methods.{$this->value}");
    }
}
