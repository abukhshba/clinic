<?php

namespace App\Filament\Resources\Patients\Actions;

use App\Enums\VisitStatus;
use App\Models\Patient;
use App\Models\QueueEntry;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Lets an action work both on the patient profile (record = Patient) and in the doctor's queue (record = QueueEntry).
 */
trait ResolvesPatientContext
{
    protected static function patientOf(Model $record): Patient
    {
        if ($record instanceof QueueEntry) {
            return $record->patient;
        }

        if ($record instanceof Patient) {
            return $record;
        }

        throw new InvalidArgumentException('Pregnancy actions need a patient or a queue entry.');
    }

    /**
     * The visit in progress that the current user may write in, or null.
     */
    protected static function currentVisitOf(Model $record): ?Visit
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return null;
        }

        if ($record instanceof QueueEntry) {
            $visit = $record->visit;

            return $visit !== null && $visit->status === VisitStatus::InProgress && $user->can('update', $visit) ? $visit : null;
        }

        return self::patientOf($record)->currentVisitFor($user);
    }

    protected static function canManagePregnancies(Model $record): bool
    {
        return auth()->user()?->can('managePregnancies', self::patientOf($record)) ?? false;
    }
}
