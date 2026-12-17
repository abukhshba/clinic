<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * An advance booking (not an actual visit).
 *
 * @property int $id
 * @property int $patient_id
 * @property int $doctor_id
 * @property Carbon $appointment_date
 * @property string $start_time
 * @property string $end_time
 * @property AppointmentStatus $status
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['patient_id', 'doctor_id', 'appointment_date', 'start_time', 'end_time', 'status', 'notes', 'created_by'])]
class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'booked',
    ];

    protected function casts(): array
    {
        return [
            'appointment_date' => 'date',
            'status' => AppointmentStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * @return BelongsTo<Doctor, $this>
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The queue entry created when the patient arrived; null until check-in.
     *
     * @return HasOne<QueueEntry, $this>
     */
    public function queueEntry(): HasOne
    {
        return $this->hasOne(QueueEntry::class);
    }

    /**
     * Only today's booked appointments can be checked in.
     */
    public function canBeCheckedIn(): bool
    {
        return $this->status === AppointmentStatus::Booked && $this->appointment_date->isToday();
    }

    /**
     * Front desk sees every appointment; a doctor only their own; anyone else nothing.
     *
     * @param  Builder<Appointment>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->managesFrontDesk()) {
            return;
        }

        if ($user->isDoctor() && $user->doctor_id !== null) {
            $query->where('doctor_id', $user->doctor_id);

            return;
        }

        $query->whereRaw('1 = 0');
    }

    /**
     * A time range in the current locale, e.g. "5:00 PM – 5:30 PM" or "5:00 م – 5:30 م".
     */
    public static function formatTimeRange(string $startTime, string $endTime): string
    {
        return Carbon::parse($startTime)->translatedFormat('g:i A').' – '.Carbon::parse($endTime)->translatedFormat('g:i A');
    }

    public function timeRangeLabel(): string
    {
        return self::formatTimeRange($this->start_time, $this->end_time);
    }

    /**
     * Appointments of a doctor that overlap the given time range and still occupy the slot.
     * Two ranges overlap when each one starts before the other ends (touching ranges do not overlap).
     *
     * @param  Builder<Appointment>  $query
     */
    public function scopeOverlapping(Builder $query, int $doctorId, string $date, string $startTime, string $endTime): void
    {
        $query->where('doctor_id', $doctorId)
            ->whereDate('appointment_date', $date)
            ->whereIn('status', AppointmentStatus::slotBlocking())
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime);
    }
}
