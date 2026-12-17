<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasColor, HasLabel
{
    case Admin = 'admin';
    case Receptionist = 'receptionist';
    case Doctor = 'doctor';

    public function getLabel(): string
    {
        return __("users.roles.{$this->value}");
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Admin => 'danger',
            self::Receptionist => 'info',
            self::Doctor => 'success',
        };
    }
}
