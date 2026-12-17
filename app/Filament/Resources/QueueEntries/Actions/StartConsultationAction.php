<?php

namespace App\Filament\Resources\QueueEntries\Actions;

use App\Enums\QueueStatus;
use App\Filament\Resources\QueueEntries\Actions\Concerns\ReportsWorkflowErrors;
use App\Models\QueueEntry;
use App\Services\QueueService;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

class StartConsultationAction extends Action
{
    use ReportsWorkflowErrors;

    public static function getDefaultName(): ?string
    {
        return 'startConsultation';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('queue.actions.start'))
            ->icon(Heroicon::OutlinedPlay)
            ->color('info')
            ->button()
            ->size('sm')
            ->visible(fn (QueueEntry $record): bool => $record->status === QueueStatus::Waiting && (auth()->user()?->can('consult', $record) ?? false))
            ->action(fn (QueueEntry $record) => $this->runWorkflowStep(fn () => app(QueueService::class)->startConsultation($record)))
            ->successNotificationTitle(__('queue.notifications.started'));
    }
}
