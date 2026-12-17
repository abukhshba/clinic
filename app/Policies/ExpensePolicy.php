<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;

/**
 * Expenses are managed by admins only.
 */
class ExpensePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Expense $expense): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Expense $expense): bool
    {
        return $user->isAdmin();
    }

    /**
     * Expenses entered by mistake can be removed; they are not linked to any other record.
     */
    public function delete(User $user, Expense $expense): bool
    {
        return $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
