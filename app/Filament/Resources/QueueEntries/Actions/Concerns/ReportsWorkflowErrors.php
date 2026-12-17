<?php

namespace App\Filament\Resources\QueueEntries\Actions\Concerns;

use Closure;
use Illuminate\Validation\ValidationException;

/**
 * Shows a workflow rule violation (e.g. "already checked in") as a notification and keeps the modal open.
 */
trait ReportsWorkflowErrors
{
    use HaltsWithNotification;

    protected function runWorkflowStep(Closure $step): void
    {
        try {
            $step();
        } catch (ValidationException $exception) {
            $this->reportAndHalt($exception);
        }

        $this->success();
    }
}
