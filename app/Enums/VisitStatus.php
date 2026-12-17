<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum VisitStatus: string implements HasColor, HasLabel
{
    case InProgress = 'in_progress';
    case Completed = 'completed';

    public function getLabel(): string
    {
        return __("visits.statuses.{$this->value}");
    }

    public function getColor(): string
    {
        return match ($this) {
            self::InProgress => 'info',
            self::Completed => 'success',
        };
    }
}
