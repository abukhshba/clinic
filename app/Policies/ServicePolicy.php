<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\User;

/**
 * Receptionists can look up services; only admins change them.
 * Services are never deleted (future visits will reference them): deactivate them instead.
 */
class ServicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->managesFrontDesk();
    }

    public function view(User $user, Service $service): bool
    {
        return $user->managesFrontDesk();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Service $service): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Service $service): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
