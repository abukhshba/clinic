<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PregnancyStatus: string implements HasColor, HasLabel
{
    case Ongoing = 'ongoing';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return __("pregnancies.statuses.{$this->value}");
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Ongoing => 'success',
            self::Completed => 'info',
            self::Cancelled => 'gray',
        };
    }
}
