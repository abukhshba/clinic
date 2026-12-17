<?php

namespace App\Policies;

use App\Models\QueueEntry;
use App\Models\User;

/**
 * Front desk checks patients in and runs every doctor's queue. A doctor runs their own consultations from the dashboard.
 * Queue entries are never deleted: cancel a waiting entry instead.
 */
class QueueEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->managesFrontDesk();
    }

    public function view(User $user, QueueEntry $queueEntry): bool
    {
        return $user->managesFrontDesk() || $user->worksAs($queueEntry->doctor_id);
    }

    /**
     * Check a patient in (from an appointment or as a walk-in).
     */
    public function create(User $user): bool
    {
        return $user->managesFrontDesk();
    }

    /**
     * Correct the service, amount or payment details (e.g. record a payment collected later).
     */
    public function update(User $user, QueueEntry $queueEntry): bool
    {
        return $user->managesFrontDesk();
    }

    /**
     * Start or complete the consultation. Front desk can do it too, for doctors without a login.
     */
    public function consult(User $user, QueueEntry $queueEntry): bool
    {
        return $user->managesFrontDesk() || $user->worksAs($queueEntry->doctor_id);
    }

    /**
     * Collect money from the patient (at check-in or later).
     */
    public function collectPayment(User $user, QueueEntry $queueEntry): bool
    {
        return $user->managesFrontDesk();
    }

    public function cancel(User $user, QueueEntry $queueEntry): bool
    {
        return $user->managesFrontDesk();
    }

    public function delete(User $user, QueueEntry $queueEntry): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
