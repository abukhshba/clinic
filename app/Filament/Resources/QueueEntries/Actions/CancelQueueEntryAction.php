<?php

namespace App\Filament\Resources\QueueEntries\Actions;

use App\Enums\QueueStatus;
use App\Filament\Resources\QueueEntries\Actions\Concerns\ReportsWorkflowErrors;
use App\Models\QueueEntry;
use App\Models\User;
use App\Services\QueueService;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

/**
 * The patient leaves before being seen: the entry and the appointment are cancelled and any fees paid are refunded.
 */
class CancelQueueEntryAction extends Action
{
    use ReportsWorkflowErrors;

    public static function getDefaultName(): ?string
    {
        return 'cancelQueueEntry';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('queue.actions.cancel'))
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription(fn (QueueEntry $record): string => (float) $record->paidAmount() > 0
                ? __('queue.cancel_with_refund_description', ['amount' => $record->paidAmount()])
                : __('queue.cancel_description'))
            ->visible(fn (QueueEntry $record): bool => $record->status === QueueStatus::Waiting && (auth()->user()?->can('cancel', $record) ?? false))
            ->action(function (QueueEntry $record): void {
                $user = auth()->user();

                $this->runWorkflowStep(fn () => app(QueueService::class)->cancel($record, $user instanceof User ? $user : null));
            })
            ->successNotificationTitle(__('queue.notifications.cancelled'));
    }
}
