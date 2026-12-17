<?php

namespace App\Filament\Resources\QueueEntries\Actions;

use App\Filament\Resources\Doctors\Schemas\DoctorSelect;
use App\Filament\Resources\Patients\Schemas\PatientForm;
use App\Filament\Resources\QueueEntries\Schemas\CheckInForm;
use App\Models\QueueEntry;
use App\Models\Service;
use App\Models\User;
use App\Services\QueueService;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

/**
 * Check in a patient without an appointment. They join the same queue as appointment patients.
 */
class WalkInCheckInAction extends CreateAction
{
    public static function getDefaultName(): ?string
    {
        return 'walkIn';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->model(QueueEntry::class)
            ->label(__('queue.actions.walk_in'))
            ->icon(Heroicon::OutlinedUserPlus)
            ->modalHeading(__('queue.actions.walk_in'))
            ->modalSubmitActionLabel(__('queue.actions.check_in'))
            ->createAnother(false)
            ->schema([
                Grid::make(PatientForm::TWO_COLUMNS)->schema([
                    PatientForm::patientSelect(),
                    DoctorSelect::make()
                        // Services differ per doctor.
                        ->afterStateUpdated(fn (Set $set, mixed $state) => $set('service_id', Service::defaultIdFor(is_numeric($state) ? (int) $state : null))),
                    ...CheckInForm::components(),
                ]),
            ])
            ->using(function (array $data): QueueEntry {
                $user = auth()->user();

                try {
                    return app(QueueService::class)->checkInWalkIn($data, $user instanceof User ? $user : null);
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->danger()
                        ->title(collect($exception->errors())->flatten()->first())
                        ->send();

                    // Keeps the modal open with what was typed (same as Action::halt()).
                    throw new Halt;
                }
            })
            ->successNotificationTitle(__('queue.notifications.checked_in'));
    }
}
