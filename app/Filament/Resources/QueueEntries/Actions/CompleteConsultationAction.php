<?php

namespace App\Filament\Resources\QueueEntries\Actions;

use App\Enums\QueueStatus;
use App\Enums\VisitType;
use App\Filament\Resources\QueueEntries\Actions\Concerns\ReportsWorkflowErrors;
use App\Models\QueueEntry;
use App\Services\QueueService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;

/**
 * Closes the consultation. The medical fields are only shown to users allowed to edit the visit
 * (the treating doctor or an admin), so a receptionist can complete it for a doctor without a login.
 */
class CompleteConsultationAction extends Action
{
    use ReportsWorkflowErrors;

    public static function getDefaultName(): ?string
    {
        return 'completeConsultation';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('queue.actions.complete'))
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->button()
            ->size('sm')
            ->visible(fn (QueueEntry $record): bool => $record->status === QueueStatus::InConsultation && (auth()->user()?->can('consult', $record) ?? false))
            ->modalHeading(fn (QueueEntry $record): string => __('queue.complete_heading', ['patient' => $record->patient->name]))
            ->modalSubmitActionLabel(__('queue.actions.complete'))
            ->fillForm(fn (QueueEntry $record): array => [
                'visit_type' => $record->visit?->visit_type,
                'notes' => $record->visit?->notes,
            ])
            ->schema(fn (QueueEntry $record): array => self::canEditVisit($record) ? [
                Select::make('visit_type')
                    ->label(__('visits.fields.visit_type'))
                    ->options(VisitType::class),
                Textarea::make('notes')
                    ->label(__('visits.fields.notes'))
                    ->rows(6),
            ] : [])
            ->action(function (QueueEntry $record, array $data): void {
                // Never let a user without access to the medical record overwrite it.
                $visitData = self::canEditVisit($record) ? $data : [];

                $this->runWorkflowStep(fn () => app(QueueService::class)->completeConsultation($record, $visitData));
            })
            ->successNotificationTitle(__('queue.notifications.completed'));
    }

    protected static function canEditVisit(QueueEntry $record): bool
    {
        return $record->visit !== null && (auth()->user()?->can('update', $record->visit) ?? false);
    }
}
