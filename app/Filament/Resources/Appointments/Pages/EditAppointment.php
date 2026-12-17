<?php

namespace App\Filament\Resources\Appointments\Pages;

use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\Appointment;
use App\Services\AppointmentService;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * Appointments are never deleted: cancel them instead so the history is kept.
 */
class EditAppointment extends EditRecord
{
    protected static string $resource = AppointmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }

    /**
     * @param  Appointment  $record
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return AppointmentResource::throughFormErrors(
            fn () => app(AppointmentService::class)->update($record, $data),
        );
    }
}
