<?php

namespace App\Models;

use App\Enums\PregnancyStatus;
use Database\Factories\PregnancyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One pregnancy of a patient. Each pregnancy is its own record; a new one never overwrites an older one.
 * Started and closed through App\Services\PregnancyService.
 *
 * @property int $id
 * @property int $patient_id
 * @property int|null $doctor_id
 * @property Carbon|null $last_menstrual_period
 * @property Carbon|null $pregnancy_start_date
 * @property Carbon $expected_delivery_date
 * @property PregnancyStatus $status
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['patient_id', 'doctor_id', 'last_menstrual_period', 'pregnancy_start_date', 'expected_delivery_date', 'status', 'notes'])]
class Pregnancy extends Model
{
    /** @use HasFactory<PregnancyFactory> */
    use HasFactory;

    /**
     * Naegele's rule: the expected delivery date is 280 days after the last menstrual period.
     */
    public const GESTATION_DAYS = 280;

    protected $attributes = [
        'status' => 'ongoing',
    ];

    protected function casts(): array
    {
        return [
            'last_menstrual_period' => 'date',
            'pregnancy_start_date' => 'date',
            'expected_delivery_date' => 'date',
            'status' => PregnancyStatus::class,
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
     * @return HasMany<PregnancyFollowup, $this>
     */
    public function followups(): HasMany
    {
        return $this->hasMany(PregnancyFollowup::class)->orderBy('followup_date');
    }

    public function isOngoing(): bool
    {
        return $this->status === PregnancyStatus::Ongoing;
    }

    /**
     * Gestational age today ("24 weeks 3 days"), counted from the LMP or back from the EDD. Null once the pregnancy is closed.
     */
    public function gestationalAgeLabel(): ?string
    {
        if (! $this->isOngoing()) {
            return null;
        }

        $lmp = $this->last_menstrual_period ?? $this->expected_delivery_date->copy()->subDays(self::GESTATION_DAYS);
        $days = (int) $lmp->diffInDays(today());

        return __('pregnancies.gestational_age', ['weeks' => intdiv($days, 7), 'days' => $days % 7]);
    }
}
