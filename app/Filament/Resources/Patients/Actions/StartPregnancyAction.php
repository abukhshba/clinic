<?php

namespace App\Filament\Resources\Patients\Actions;

use App\Filament\Resources\Patients\Schemas\PregnancyForm;
use App\Filament\Resources\QueueEntries\Actions\Concerns\ReportsWorkflowErrors;
use App\Models\User;
use App\Services\PregnancyService;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * "Start new pregnancy": a new, independent pregnancy record. Earlier pregnancies are untouched.
 */
class StartPregnancyAction extends Action
{
    use ReportsWorkflowErrors;
    use ResolvesPatientContext;

    public static function getDefaultName(): ?string
    {
        return 'startPregnancy';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('pregnancies.actions.start'))
            ->icon(Heroicon::OutlinedPlusCircle)
            ->color('success')
            ->visible(fn (Model $record): bool => self::canManagePregnancies($record)
                && ! self::patientOf($record)->ongoingPregnancy()->exists())
            ->modalHeading(fn (Model $record): string => __('pregnancies.actions.start').' — '.self::patientOf($record)->name)
            ->schema(PregnancyForm::components())
            ->action(function (Model $record, array $data): void {
                $user = auth()->user();
                $doctorId = ($user instanceof User ? $user->doctor_id : null) ?? self::currentVisitOf($record)?->doctor_id;

                $this->runWorkflowStep(fn () => app(PregnancyService::class)->start(self::patientOf($record), $data, $doctorId));
            })
            ->successNotificationTitle(__('pregnancies.notifications.started'));
    }
}
