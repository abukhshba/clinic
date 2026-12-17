<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Interface languages. Arabic is the default (see config app.locale).
 */
enum Locale: string implements HasLabel
{
    case Arabic = 'ar';
    case English = 'en';

    /**
     * Each language is always shown in its own script so users can find it whatever the current language is.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Arabic => 'العربية',
            self::English => 'English',
        };
    }
}
