<?php

namespace App\Policies;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;

/**
 * Front desk books and changes appointments for every doctor; a doctor only sees their own agenda.
 * Appointments are never deleted: cancel them instead so the history is kept.
 */
class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->managesFrontDesk() || ($user->isDoctor() && $user->doctor_id !== null);
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return $user->managesFrontDesk() || $user->worksAs($appointment->doctor_id);
    }

    public function create(User $user): bool
    {
        return $user->managesFrontDesk();
    }

    /**
     * Once the patient has arrived the appointment is part of the queue: change the queue entry instead.
     */
    public function update(User $user, Appointment $appointment): bool
    {
        return $user->managesFrontDesk() && $appointment->status !== AppointmentStatus::CheckedIn;
    }

    public function delete(User $user, Appointment $appointment): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
