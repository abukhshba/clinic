<?php

namespace App\Filament\Resources\QueueEntries\Actions\Concerns;

use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Validation\ValidationException;

/**
 * Shows a business-rule violation as a notification and stops the action, keeping its modal open.
 */
trait HaltsWithNotification
{
    /**
     * @throws Halt
     */
    protected function reportAndHalt(ValidationException $exception): never
    {
        Notification::make()
            ->danger()
            ->title(collect($exception->errors())->flatten()->first())
            ->send();

        throw new Halt;
    }
}
