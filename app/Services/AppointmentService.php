<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Single source of truth for appointment booking rules.
 */
class AppointmentService
{
    /**
     * Attributes that decide whether an appointment occupies a doctor's time slot.
     */
    private const SLOT_ATTRIBUTES = ['doctor_id', 'appointment_date', 'start_time', 'end_time', 'status'];

    /**
     * Return a human-readable reason why the slot cannot be booked, or null when it is available.
     */
    public function slotError(int $doctorId, string $date, string $startTime, string $endTime, ?int $ignoreAppointmentId = null): ?string
    {
        $startTime = self::normalizeTime($startTime);
        $endTime = self::normalizeTime($endTime);

        if ($endTime <= $startTime) {
            return __('appointments.errors.end_before_start');
        }

        $doctor = Doctor::find($doctorId);

        if (! $doctor) {
            return __('appointments.errors.doctor_missing');
        }

        if (! $doctor->is_active) {
            return __('appointments.errors.doctor_inactive', ['doctor' => $doctor->name]);
        }

        if (! $doctor->worksDuring(Carbon::parse($date), $startTime, $endTime)) {
            return __('appointments.errors.outside_working_hours', ['doctor' => $doctor->name]);
        }

        $conflict = Appointment::query()
            ->overlapping($doctorId, $date, $startTime, $endTime)
            ->when($ignoreAppointmentId, fn ($query) => $query->whereKeyNot($ignoreAppointmentId))
            ->with('patient')
            ->first();

        if ($conflict) {
            return __('appointments.errors.conflict', [
                'doctor' => $doctor->name,
                'time' => $conflict->timeRangeLabel(),
                'patient' => $conflict->patient->name,
            ]);
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function create(array $data, ?User $createdBy = null): Appointment
    {
        return DB::transaction(function () use ($data, $createdBy): Appointment {
            $data = $this->prepare($data);
            $this->ensureSlotIsAvailable($data);

            return Appointment::create([...$data, 'created_by' => $createdBy?->id]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function update(Appointment $appointment, array $data): Appointment
    {
        return DB::transaction(function () use ($appointment, $data): Appointment {
            $data = $this->prepare([
                ...$appointment->only(['doctor_id', 'start_time', 'end_time', 'status']),
                'appointment_date' => $appointment->appointment_date,
                ...$data,
            ]);

            $appointment->fill($data);

            // Editing only the notes must keep working even if the doctor's schedule has changed since booking.
            if ($appointment->isDirty(self::SLOT_ATTRIBUTES)) {
                $this->ensureSlotIsAvailable($data, $appointment->id);
            }

            $appointment->save();

            return $appointment;
        });
    }

    public static function normalizeTime(string $time): string
    {
        return Carbon::parse($time)->format('H:i:s');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepare(array $data): array
    {
        $data['appointment_date'] = Carbon::parse($data['appointment_date'])->toDateString();
        $data['start_time'] = self::normalizeTime($data['start_time']);
        $data['end_time'] = self::normalizeTime($data['end_time']);

        return $data;
    }

    /**
     * Must run inside a transaction: locking the doctor row serialises concurrent bookings for the same doctor.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    private function ensureSlotIsAvailable(array $data, ?int $ignoreAppointmentId = null): void
    {
        $status = $data['status'] ?? AppointmentStatus::Booked;
        $status = $status instanceof AppointmentStatus ? $status : AppointmentStatus::from($status);

        // Cancelled / no-show appointments do not occupy the slot, so there is nothing to check.
        if (! $status->blocksTimeSlot()) {
            return;
        }

        Doctor::query()->whereKey($data['doctor_id'])->lockForUpdate()->first();

        $error = $this->slotError((int) $data['doctor_id'], $data['appointment_date'], $data['start_time'], $data['end_time'], $ignoreAppointmentId);

        if ($error) {
            throw ValidationException::withMessages(['start_time' => $error]);
        }
    }
}
