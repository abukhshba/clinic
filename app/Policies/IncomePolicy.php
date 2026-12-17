<?php

namespace App\Policies;

use App\Models\Income;
use App\Models\User;

/**
 * Manual incomes are managed by admins only.
 */
class IncomePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Income $income): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Income $income): bool
    {
        return $user->isAdmin();
    }

    /**
     * Entries made by mistake can be removed (their split is removed with them).
     */
    public function delete(User $user, Income $income): bool
    {
        return $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
