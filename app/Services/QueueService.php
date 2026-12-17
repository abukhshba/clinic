<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\QueueStatus;
use App\Enums\VisitStatus;
use App\Enums\VisitType;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Payment;
use App\Models\QueueEntry;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Single source of truth for the arrival -> queue -> consultation workflow.
 *
 * Lock order (to avoid deadlocks): appointment, then doctor, then queue entry.
 */
class QueueService
{
    /**
     * The patient of a booked appointment has arrived: put them in their doctor's queue.
     *
     * @param  array<string, mixed>  $data  service_id, amount, payment_method, notes
     *
     * @throws ValidationException
     */
    public function checkInAppointment(Appointment $appointment, array $data, ?User $checkedInBy = null): QueueEntry
    {
        return DB::transaction(function () use ($appointment, $data, $checkedInBy): QueueEntry {
            // Two receptionists clicking "arrived" at once must not both check the appointment in.
            $appointment = Appointment::query()->whereKey($appointment->id)->lockForUpdate()->firstOrFail();

            if ($appointment->queueEntry()->exists() || $appointment->status === AppointmentStatus::CheckedIn) {
                throw ValidationException::withMessages(['appointment' => __('queue.errors.already_checked_in')]);
            }

            if (! $appointment->canBeCheckedIn()) {
                throw ValidationException::withMessages(['appointment' => __('queue.errors.appointment_not_checkable')]);
            }

            $entry = $this->addToQueue($appointment->patient_id, $appointment->doctor_id, $appointment->id, $data, $checkedInBy);

            $appointment->update(['status' => AppointmentStatus::CheckedIn]);

            return $entry;
        });
    }

    /**
     * A patient without an appointment has arrived: put them in the chosen doctor's queue.
     *
     * @param  array<string, mixed>  $data  patient_id, doctor_id, service_id, amount, payment_method, notes
     *
     * @throws ValidationException
     */
    public function checkInWalkIn(array $data, ?User $checkedInBy = null): QueueEntry
    {
        $identity = Validator::make($data, [
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
        ])->validate();

        return DB::transaction(fn (): QueueEntry => $this->addToQueue(
            (int) $identity['patient_id'],
            (int) $identity['doctor_id'],
            null,
            $data,
            $checkedInBy,
        ));
    }

    /**
     * Correct the service, the amount charged or the reception notes. Payments are not changed here.
     *
     * @param  array<string, mixed>  $data  service_id, amount, notes
     *
     * @throws ValidationException
     */
    public function updateCheckIn(QueueEntry $entry, array $data): QueueEntry
    {
        if ($entry->status === QueueStatus::Cancelled) {
            throw ValidationException::withMessages(['status' => __('queue.errors.cancelled')]);
        }

        $details = $this->validateCheckInDetails($data, $entry->doctor_id);

        if ((float) $details['amount'] < (float) $entry->paidAmount()) {
            throw ValidationException::withMessages(['amount' => __('payments.errors.charged_below_paid', ['paid' => $entry->paidAmount()])]);
        }

        $entry->update($details);

        return $entry;
    }

    /**
     * Collect money from the patient (at check-in or later, in full or in part). Never more than what is still owed.
     *
     * @param  array<string, mixed>  $data  amount, payment_method, notes
     *
     * @throws ValidationException
     */
    public function recordPayment(QueueEntry $entry, array $data, ?User $receivedBy = null): Payment
    {
        $data = Validator::make($data, [
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'notes' => ['nullable', 'string'],
        ])->validate();

        return DB::transaction(function () use ($entry, $data, $receivedBy): Payment {
            // Serialises payments for the same entry so two receptionists cannot both collect the balance.
            $entry = QueueEntry::query()->whereKey($entry->id)->lockForUpdate()->firstOrFail();

            if ($entry->status === QueueStatus::Cancelled) {
                throw ValidationException::withMessages(['amount' => __('queue.errors.cancelled')]);
            }

            if ((float) $data['amount'] > (float) $entry->balance()) {
                throw ValidationException::withMessages(['amount' => __('payments.errors.more_than_balance', ['balance' => $entry->balance()])]);
            }

            return $entry->payments()->create([
                'amount' => $data['amount'],
                'payment_method' => $data['payment_method'],
                'paid_at' => now(),
                'received_by' => $receivedBy?->id,
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }

    /**
     * The doctor calls the patient in: open the visit and mark the queue entry as in consultation.
     *
     * @throws ValidationException
     */
    public function startConsultation(QueueEntry $entry): Visit
    {
        return DB::transaction(function () use ($entry): Visit {
            Doctor::query()->whereKey($entry->doctor_id)->lockForUpdate()->first();
            $entry = QueueEntry::query()->whereKey($entry->id)->lockForUpdate()->firstOrFail();

            if ($entry->status !== QueueStatus::Waiting) {
                throw ValidationException::withMessages(['status' => __('queue.errors.not_waiting')]);
            }

            $current = QueueEntry::query()
                ->where('doctor_id', $entry->doctor_id)
                ->where('status', QueueStatus::InConsultation)
                ->with('patient')
                ->first();

            if ($current) {
                throw ValidationException::withMessages([
                    'status' => __('queue.errors.doctor_busy', ['patient' => $current->patient->name]),
                ]);
            }

            if ($entry->visit()->exists()) {
                throw ValidationException::withMessages(['status' => __('queue.errors.visit_exists')]);
            }

            $startedAt = now();

            $entry->update([
                'status' => QueueStatus::InConsultation,
                'consultation_started_at' => $startedAt,
            ]);

            return Visit::create([
                'patient_id' => $entry->patient_id,
                'doctor_id' => $entry->doctor_id,
                'queue_entry_id' => $entry->id,
                'started_at' => $startedAt,
                'status' => VisitStatus::InProgress,
            ]);
        });
    }

    /**
     * The consultation is over: close the visit (with the doctor's notes) and the queue entry together.
     *
     * @param  array<string, mixed>  $visitData  notes, visit_type
     *
     * @throws ValidationException
     */
    public function completeConsultation(QueueEntry $entry, array $visitData = []): Visit
    {
        $visitData = Validator::make($visitData, [
            'notes' => ['nullable', 'string'],
            'visit_type' => ['nullable', Rule::enum(VisitType::class)],
        ])->validate();

        return DB::transaction(function () use ($entry, $visitData): Visit {
            $entry = QueueEntry::query()->whereKey($entry->id)->lockForUpdate()->firstOrFail();

            if ($entry->status !== QueueStatus::InConsultation) {
                throw ValidationException::withMessages(['status' => __('queue.errors.not_in_consultation')]);
            }

            /** @var Visit $visit */
            $visit = $entry->visit()->firstOrFail();
            $completedAt = now();

            $visit->update([
                ...$visitData,
                'completed_at' => $completedAt,
                'status' => VisitStatus::Completed,
            ]);

            $entry->update([
                'status' => QueueStatus::Completed,
                'consultation_completed_at' => $completedAt,
            ]);

            return $visit;
        });
    }

    /**
     * The patient leaves before being seen. Only waiting entries can be cancelled; the record is kept.
     * Whatever was paid is given back as refund rows (money out, same method, same amount): payments are
     * never deleted. A booked appointment is marked as cancelled.
     *
     * @throws ValidationException
     */
    public function cancel(QueueEntry $entry, ?User $cancelledBy = null): QueueEntry
    {
        return DB::transaction(function () use ($entry, $cancelledBy): QueueEntry {
            $entry = QueueEntry::query()->whereKey($entry->id)->lockForUpdate()->firstOrFail();

            if ($entry->status !== QueueStatus::Waiting) {
                throw ValidationException::withMessages(['status' => __('queue.errors.not_waiting')]);
            }

            $paidByMethod = $entry->payments()
                ->selectRaw('payment_method, sum(amount) as paid')
                ->groupBy('payment_method')
                ->toBase()
                ->pluck('paid', 'payment_method');

            foreach ($paidByMethod as $method => $paid) {
                if ((float) $paid > 0) {
                    $entry->payments()->create([
                        'type' => PaymentType::Refund,
                        'amount' => number_format(-(float) $paid, 2, '.', ''),
                        'payment_method' => $method,
                        'paid_at' => now(),
                        'received_by' => $cancelledBy?->id,
                    ]);
                }
            }

            $entry->update(['status' => QueueStatus::Cancelled]);
            $entry->appointment?->update(['status' => AppointmentStatus::Cancelled]);

            return $entry;
        });
    }

    /**
     * Must run inside a transaction: locking the doctor row serialises check-ins for the same doctor,
     * so two receptionists can never hand out the same queue number (the unique index is the backstop).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    private function addToQueue(int $patientId, int $doctorId, ?int $appointmentId, array $data, ?User $checkedInBy): QueueEntry
    {
        $doctor = Doctor::query()->whereKey($doctorId)->lockForUpdate()->firstOrFail();

        if (! $doctor->is_active) {
            throw ValidationException::withMessages(['doctor_id' => __('appointments.errors.doctor_inactive', ['doctor' => $doctor->name])]);
        }

        $details = $this->validateCheckInDetails($data, $doctor->id);
        $paymentMethod = Validator::make($data, ['payment_method' => ['nullable', Rule::enum(PaymentMethod::class)]])
            ->validate()['payment_method'] ?? null;
        $checkedInAt = now();
        $queueDate = $checkedInAt->toDateString();

        $lastNumber = QueueEntry::query()
            ->where('doctor_id', $doctor->id)
            ->whereDate('queue_date', $queueDate)
            ->max('queue_number');

        $entry = QueueEntry::create([
            ...$details,
            'patient_id' => $patientId,
            'doctor_id' => $doctor->id,
            'appointment_id' => $appointmentId,
            'queue_date' => $queueDate,
            'queue_number' => ((int) $lastNumber) + 1,
            'checked_in_at' => $checkedInAt,
            'status' => QueueStatus::Waiting,
            'created_by' => $checkedInBy?->id,
        ]);

        // Choosing a payment method at check-in means the amount charged was collected in full.
        if ($paymentMethod !== null && (float) $entry->amount > 0) {
            $entry->payments()->create([
                'amount' => $entry->amount,
                'payment_method' => $paymentMethod,
                'paid_at' => $checkedInAt,
                'received_by' => $checkedInBy?->id,
            ]);
        }

        return $entry;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{service_id: int, amount: string, notes: ?string}
     *
     * @throws ValidationException
     */
    private function validateCheckInDetails(array $data, int $doctorId): array
    {
        $validated = Validator::make($data, [
            'service_id' => [
                'required',
                'integer',
                // The service must be one of this doctor's active services.
                Rule::exists('services', 'id')->where('doctor_id', $doctorId)->where('is_active', true),
            ],
            'amount' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'notes' => ['nullable', 'string'],
        ], [
            'service_id.exists' => __('queue.errors.service_not_offered'),
        ])->validate();

        return [
            'service_id' => (int) $validated['service_id'],
            'amount' => (string) $validated['amount'],
            'notes' => $validated['notes'] ?? null,
        ];
    }
}
