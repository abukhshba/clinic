<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;

/**
 * Front desk manages every patient's basic information; a doctor only sees patients booked with or checked in for them.
 * The medical record (history notes, visits, pregnancies) is for admins and the patient's doctors only.
 */
class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->managesFrontDesk() || ($user->isDoctor() && $user->doctor_id !== null);
    }

    public function view(User $user, Patient $patient): bool
    {
        return $user->managesFrontDesk() || $this->isTreatingDoctor($user, $patient);
    }

    public function create(User $user): bool
    {
        return $user->managesFrontDesk();
    }

    public function update(User $user, Patient $patient): bool
    {
        return $user->managesFrontDesk();
    }

    /**
     * Only patients registered by mistake (no history) can be deleted.
     */
    public function delete(User $user, Patient $patient): bool
    {
        return $user->managesFrontDesk() && ! $patient->hasHistory();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    /**
     * See and edit the medical history notes. Receptionists never see medical content.
     */
    public function viewMedicalRecord(User $user, Patient $patient): bool
    {
        return $user->isAdmin() || $this->isTreatingDoctor($user, $patient);
    }

    public function updateMedicalRecord(User $user, Patient $patient): bool
    {
        return $this->viewMedicalRecord($user, $patient);
    }

    /**
     * Start pregnancies and record follow-ups: admins, and the patient's doctors who follow pregnancies (OB/GYN).
     */
    public function managePregnancies(User $user, Patient $patient): bool
    {
        if (! $patient->canHavePregnancies()) {
            return false;
        }

        return $user->isAdmin() || ($user->handlesPregnancies() && $this->isTreatingDoctor($user, $patient));
    }

    private function isTreatingDoctor(User $user, Patient $patient): bool
    {
        return $user->isDoctor() && $user->doctor_id !== null && $patient->isPatientOf($user->doctor_id);
    }
}
