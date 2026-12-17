<?php

namespace App\Models;

use App\Enums\VisitStatus;
use App\Enums\VisitType;
use Database\Factories\VisitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * An actual medical consultation (not an appointment). Started and completed through App\Services\QueueService.
 *
 * @property int $id
 * @property int $patient_id
 * @property int $doctor_id
 * @property int $queue_entry_id
 * @property VisitType|null $visit_type
 * @property string|null $notes
 * @property Carbon $started_at
 * @property Carbon|null $completed_at
 * @property VisitStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['patient_id', 'doctor_id', 'queue_entry_id', 'visit_type', 'notes', 'started_at', 'completed_at', 'status'])]
class Visit extends Model
{
    /** @use HasFactory<VisitFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'in_progress',
    ];

    protected function casts(): array
    {
        return [
            'visit_type' => VisitType::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'status' => VisitStatus::class,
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
     * @return BelongsTo<QueueEntry, $this>
     */
    public function queueEntry(): BelongsTo
    {
        return $this->belongsTo(QueueEntry::class);
    }

    /**
     * @return HasMany<PregnancyFollowup, $this>
     */
    public function pregnancyFollowups(): HasMany
    {
        return $this->hasMany(PregnancyFollowup::class);
    }

    /**
     * Medical records: admins see every visit, a doctor only their own, everyone else nothing.
     *
     * @param  Builder<Visit>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        if ($user->isDoctor() && $user->doctor_id !== null) {
            $query->where('doctor_id', $user->doctor_id);

            return;
        }

        $query->whereRaw('1 = 0');
    }
}
