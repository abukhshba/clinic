<?php

namespace App\Models;

use App\Enums\QueueStatus;
use Database\Factories\QueueEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A patient who has actually arrived and is waiting for (or seeing) one doctor.
 * Created only through App\Services\QueueService, for appointment check-ins and walk-ins alike.
 *
 * @property int $id
 * @property int $patient_id
 * @property int $doctor_id
 * @property int|null $appointment_id Null for walk-ins.
 * @property int $service_id
 * @property Carbon $queue_date
 * @property int $queue_number
 * @property Carbon $checked_in_at
 * @property Carbon|null $consultation_started_at
 * @property Carbon|null $consultation_completed_at
 * @property QueueStatus $status
 * @property string $amount The amount charged (there is no fixed service price). Collected money is in payments.
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'patient_id', 'doctor_id', 'appointment_id', 'service_id', 'queue_date', 'queue_number', 'checked_in_at',
    'consultation_started_at', 'consultation_completed_at', 'status', 'amount', 'notes', 'created_by',
])]
class QueueEntry extends Model
{
    /** @use HasFactory<QueueEntryFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'waiting',
    ];

    protected function casts(): array
    {
        return [
            'queue_date' => 'date',
            'queue_number' => 'integer',
            'checked_in_at' => 'datetime',
            'consultation_started_at' => 'datetime',
            'consultation_completed_at' => 'datetime',
            'status' => QueueStatus::class,
            'amount' => 'decimal:2',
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
     * @return BelongsTo<Appointment, $this>
     */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasOne<Visit, $this>
     */
    public function visit(): HasOne
    {
        return $this->hasOne(Visit::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('paid_at');
    }

    /**
     * Total collected so far. Uses the `payments_sum_amount` aggregate when it was eager loaded.
     */
    public function paidAmount(): string
    {
        $sum = array_key_exists('payments_sum_amount', $this->attributes)
            ? $this->attributes['payments_sum_amount']
            : $this->payments()->sum('amount');

        return number_format((float) $sum, 2, '.', '');
    }

    /**
     * What the patient still owes (never negative).
     */
    public function balance(): string
    {
        return number_format(max(0, (float) $this->amount - (float) $this->paidAmount()), 2, '.', '');
    }

    public function isFullyPaid(): bool
    {
        return (float) $this->balance() === 0.0;
    }

    public function isWalkIn(): bool
    {
        return $this->appointment_id === null;
    }

    /**
     * Minutes from arrival to the start of the consultation (so far, while still waiting).
     */
    public function waitingMinutes(): ?int
    {
        if ($this->status === QueueStatus::Cancelled && ! $this->consultation_started_at) {
            return null;
        }

        return (int) $this->checked_in_at->diffInMinutes($this->consultation_started_at ?? now());
    }

    /**
     * Minutes the doctor spent with the patient; null until the consultation is completed.
     */
    public function consultationMinutes(): ?int
    {
        if (! $this->consultation_started_at || ! $this->consultation_completed_at) {
            return null;
        }

        return (int) $this->consultation_started_at->diffInMinutes($this->consultation_completed_at);
    }

    /**
     * Minutes from arrival until the consultation was completed; null until then.
     */
    public function totalMinutes(): ?int
    {
        return $this->consultation_completed_at
            ? (int) $this->checked_in_at->diffInMinutes($this->consultation_completed_at)
            : null;
    }

    /**
     * Front desk sees every queue; a doctor only their own; anyone else nothing.
     *
     * @param  Builder<QueueEntry>  $query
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
     * Patients still in the queue (waiting or with the doctor), in arrival order.
     *
     * @param  Builder<QueueEntry>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', [QueueStatus::Waiting, QueueStatus::InConsultation])
            ->orderBy('checked_in_at')
            ->orderBy('queue_number');
    }
}
