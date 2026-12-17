<?php

namespace App\Filament\Widgets\Concerns;

use App\Filament\Pages\Dashboard;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Dashboard widgets show the doctor whose tab is open (a doctor always sees only themself).
 */
trait FollowsSelectedDoctor
{
    use InteractsWithPageFilters;

    public static function canView(): bool
    {
        return Dashboard::doctorOptions()->isNotEmpty();
    }

    protected function doctorId(): ?int
    {
        return Dashboard::selectedDoctorId($this->pageFilters);
    }

    protected function doctorName(): ?string
    {
        $doctorId = $this->doctorId();

        return $doctorId === null ? null : Dashboard::doctorOptions()->get($doctorId);
    }
}
