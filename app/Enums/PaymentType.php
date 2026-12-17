<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaymentType: string implements HasColor, HasLabel
{
    /** Money received from the patient. */
    case Payment = 'payment';

    /** Money given back to the patient (stored as a negative amount). */
    case Refund = 'refund';

    public function getLabel(): string
    {
        return __("payments.types.{$this->value}");
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Payment => 'success',
            self::Refund => 'danger',
        };
    }
}
