<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

/**
 * The payment ledger is read by admins. Payments are recorded through the queue (QueueEntryPolicy::collectPayment)
 * and are never edited or deleted, so the history is kept.
 */
class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Payment $payment): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Payment $payment): bool
    {
        return false;
    }

    public function delete(User $user, Payment $payment): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
