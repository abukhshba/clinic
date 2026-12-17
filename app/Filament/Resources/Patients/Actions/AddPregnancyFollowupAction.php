<?php

namespace App\Filament\Resources\Patients\Actions;

use App\Filament\Resources\Patients\Schemas\PregnancyForm;
use App\Filament\Resources\QueueEntries\Actions\Concerns\ReportsWorkflowErrors;
use App\Models\Pregnancy;
use App\Services\PregnancyService;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * "Add pregnancy follow-up": recorded on the ongoing pregnancy and linked to the visit in progress.
 * Optional: an ordinary consultation can be completed without it.
 */
class AddPregnancyFollowupAction extends Action
{
    use ReportsWorkflowErrors;
    use ResolvesPatientContext;

    public static function getDefaultName(): ?string
    {
        return 'addPregnancyFollowup';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('pregnancies.actions.add_followup'))
            ->icon(Heroicon::OutlinedClipboardDocumentCheck)
            ->color('info')
            ->visible(fn (Model $record): bool => self::canManagePregnancies($record)
                && self::ongoingPregnancyOf($record) !== null
                && self::currentVisitOf($record) !== null
                && ! self::ongoingPregnancyOf($record)->followups()->where('visit_id', self::currentVisitOf($record)->id)->exists())
            ->modalHeading(fn (Model $record): string => __('pregnancies.actions.add_followup').' — '.self::patientOf($record)->name)
            ->modalDescription(fn (Model $record): ?string => self::ongoingPregnancyOf($record)?->gestationalAgeLabel())
            ->schema(PregnancyForm::followupComponents())
            ->action(function (Model $record, array $data): void {
                $this->runWorkflowStep(function () use ($record, $data): void {
                    $pregnancy = self::ongoingPregnancyOf($record);
                    $visit = self::currentVisitOf($record);

                    if ($pregnancy && $visit) {
                        app(PregnancyService::class)->addFollowup($pregnancy, $visit, $data);
                    }
                });
            })
            ->successNotificationTitle(__('pregnancies.notifications.followup_added'));
    }

    protected static function ongoingPregnancyOf(Model $record): ?Pregnancy
    {
        return self::patientOf($record)->ongoingPregnancy()->first();
    }
}
