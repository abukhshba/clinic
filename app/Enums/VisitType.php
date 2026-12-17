<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum VisitType: string implements HasLabel
{
    case NewConsultation = 'new_consultation';
    case FollowUp = 'follow_up';

    public function getLabel(): string
    {
        return __("visits.types.{$this->value}");
    }
}
