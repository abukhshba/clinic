<?php

namespace App\Filament\Resources\Patients\Actions;

use App\Models\Patient;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;

/**
 * Doctors (and admins) keep the patient's medical history notes; receptionists never see them.
 */
class EditMedicalHistoryAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'editMedicalHistory';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('patients.actions.edit_medical_history'))
            ->icon(Heroicon::OutlinedDocumentText)
            ->color('gray')
            ->visible(fn (Patient $record): bool => auth()->user()?->can('updateMedicalRecord', $record) ?? false)
            ->fillForm(fn (Patient $record): array => ['medical_history' => $record->medical_history])
            ->schema([
                Textarea::make('medical_history')
                    ->label(__('patients.fields.medical_history'))
                    ->helperText(__('patients.medical_history_helper'))
                    ->rows(10),
            ])
            ->action(function (Patient $record, array $data): void {
                $record->update(['medical_history' => $data['medical_history']]);
                $this->success();
            })
            ->successNotificationTitle(__('patients.notifications.medical_history_saved'));
    }
}
