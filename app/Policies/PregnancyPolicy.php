<?php

namespace App\Policies;

use App\Models\Pregnancy;
use App\Models\User;

/**
 * Pregnancy records follow the patient's medical record rules (see PatientPolicy). Never deleted.
 */
class PregnancyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->handlesPregnancies();
    }

    public function view(User $user, Pregnancy $pregnancy): bool
    {
        return $this->viewAny($user) && $user->can('viewMedicalRecord', $pregnancy->patient);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->handlesPregnancies();
    }

    public function update(User $user, Pregnancy $pregnancy): bool
    {
        return $user->can('managePregnancies', $pregnancy->patient);
    }

    public function delete(User $user, Pregnancy $pregnancy): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
