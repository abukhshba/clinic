<?php

namespace App\Filament\Resources\QueueEntries\Actions;

use App\Filament\Resources\Patients\Schemas\PatientForm;
use App\Filament\Resources\QueueEntries\Actions\Concerns\ReportsWorkflowErrors;
use App\Filament\Resources\QueueEntries\Schemas\CheckInForm;
use App\Models\Appointment;
use App\Models\QueueEntry;
use App\Models\User;
use App\Services\QueueService;
use Filament\Actions\Action;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;

/**
 * "Patient arrived" on a booked appointment: records the arrival and puts the patient in the doctor's queue.
 */
class CheckInAppointmentAction extends Action
{
    use ReportsWorkflowErrors;

    public static function getDefaultName(): ?string
    {
        return 'checkIn';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('queue.actions.check_in'))
            ->icon(Heroicon::OutlinedArrowRightEndOnRectangle)
            ->color('success')
            ->button()
            ->size('sm')
            ->visible(fn (Appointment $record): bool => $record->canBeCheckedIn() && (auth()->user()?->can('create', QueueEntry::class) ?? false))
            ->modalHeading(fn (Appointment $record): string => __('queue.check_in_heading', ['patient' => $record->patient->name]))
            ->modalDescription(fn (Appointment $record): string => "{$record->doctor->name} — {$record->timeRangeLabel()}")
            ->modalSubmitActionLabel(__('queue.actions.check_in'))
            ->schema(fn (Appointment $record): array => [
                Grid::make(PatientForm::TWO_COLUMNS)->schema(CheckInForm::components($record->doctor_id)),
            ])
            ->action(function (Appointment $record, array $data): void {
                $user = auth()->user();

                $this->runWorkflowStep(fn () => app(QueueService::class)->checkInAppointment($record, $data, $user instanceof User ? $user : null));
            })
            ->successNotificationTitle(__('queue.notifications.checked_in'));
    }
}
