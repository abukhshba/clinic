<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Visit;

/**
 * Visits are medical records: only admins and the treating doctor see or edit them; receptionists do not.
 * Visits are created by the consultation workflow and never deleted.
 */
class VisitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || ($user->isDoctor() && $user->doctor_id !== null);
    }

    public function view(User $user, Visit $visit): bool
    {
        return $user->isAdmin() || $user->worksAs($visit->doctor_id);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Visit $visit): bool
    {
        return $user->isAdmin() || $user->worksAs($visit->doctor_id);
    }

    public function delete(User $user, Visit $visit): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
