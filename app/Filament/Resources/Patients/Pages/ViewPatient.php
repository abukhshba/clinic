<?php

namespace App\Filament\Resources\Patients\Pages;

use App\Filament\Resources\Patients\Actions\AddPregnancyFollowupAction;
use App\Filament\Resources\Patients\Actions\EditMedicalHistoryAction;
use App\Filament\Resources\Patients\Actions\StartPregnancyAction;
use App\Filament\Resources\Patients\PatientResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

/**
 * The central patient profile: basic information and medical history, then tabs for visits,
 * pregnancies, pregnancy follow-ups and appointments (each tab only for those allowed to see it).
 */
class ViewPatient extends ViewRecord
{
    protected static string $resource = PatientResource::class;

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return __('patients.tabs.profile');
    }

    protected function getHeaderActions(): array
    {
        return [
            AddPregnancyFollowupAction::make(),
            StartPregnancyAction::make(),
            ActionGroup::make([
                EditMedicalHistoryAction::make(),
                EditAction::make()
                    ->label(__('patients.actions.edit_basic')),
            ])->button()->label(__('patients.actions.edit'))->color('gray'),
        ];
    }
}
