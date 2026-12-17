<?php

namespace App\Policies;

use App\Models\Doctor;
use App\Models\User;

/**
 * Receptionists can look up doctors (working hours, services); only admins change them.
 * Doctors are never deleted: deactivate them so their history is kept.
 */
class DoctorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->managesFrontDesk();
    }

    public function view(User $user, Doctor $doctor): bool
    {
        return $user->managesFrontDesk();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Doctor $doctor): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Doctor $doctor): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
