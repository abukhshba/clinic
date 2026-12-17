<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AppointmentStatus: string implements HasColor, HasLabel
{
    case Booked = 'booked';
    case CheckedIn = 'checked_in';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    public function getLabel(): string
    {
        return __("appointments.statuses.{$this->value}");
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Booked => 'info',
            self::CheckedIn => 'success',
            self::Cancelled => 'gray',
            self::NoShow => 'danger',
        };
    }

    /**
     * Whether an appointment with this status occupies the doctor's time slot.
     */
    public function blocksTimeSlot(): bool
    {
        return in_array($this, self::slotBlocking(), true);
    }

    /**
     * @return list<self>
     */
    public static function slotBlocking(): array
    {
        return [self::Booked, self::CheckedIn];
    }

    /**
     * Statuses a receptionist may pick by hand; "checked in" is only set by the check-in workflow.
     *
     * @return array<string, string>
     */
    public static function manualOptions(): array
    {
        return collect([self::Booked, self::Cancelled, self::NoShow])
            ->mapWithKeys(fn (self $status): array => [$status->value => $status->getLabel()])
            ->all();
    }
}
