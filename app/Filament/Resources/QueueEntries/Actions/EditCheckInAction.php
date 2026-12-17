<?php

namespace App\Filament\Resources\QueueEntries\Actions;

use App\Enums\QueueStatus;
use App\Filament\Resources\QueueEntries\Actions\Concerns\ReportsWorkflowErrors;
use App\Filament\Resources\QueueEntries\Schemas\CheckInForm;
use App\Models\QueueEntry;
use App\Services\QueueService;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

/**
 * Correct the service, the amount charged or the reception notes.
 */
class EditCheckInAction extends Action
{
    use ReportsWorkflowErrors;

    public static function getDefaultName(): ?string
    {
        return 'editCheckIn';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('queue.actions.edit_check_in'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->visible(fn (QueueEntry $record): bool => $record->status !== QueueStatus::Cancelled && (auth()->user()?->can('update', $record) ?? false))
            ->fillForm(fn (QueueEntry $record): array => $record->only(['service_id', 'amount', 'notes']))
            ->schema(fn (QueueEntry $record): array => CheckInForm::components($record->doctor_id, withPayment: false))
            ->action(fn (QueueEntry $record, array $data) => $this->runWorkflowStep(fn () => app(QueueService::class)->updateCheckIn($record, $data)))
            ->successNotificationTitle(__('queue.notifications.updated'));
    }
}
