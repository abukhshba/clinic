<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Allowed transitions: waiting -> in_consultation -> completed, and waiting -> cancelled.
 */
enum QueueStatus: string implements HasColor, HasLabel
{
    case Waiting = 'waiting';
    case InConsultation = 'in_consultation';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return __("queue.statuses.{$this->value}");
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Waiting => 'gray',
            self::InConsultation => 'success',
            self::Completed => 'info',
            self::Cancelled => 'danger',
        };
    }
}
