<?php

namespace App\Models;

use Database\Factories\DoctorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $specialty
 * @property string|null $phone
 * @property bool $is_active
 * @property bool $handles_pregnancies Shows the pregnancy tools to this doctor (OB/GYN).
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'specialty', 'phone', 'is_active', 'handles_pregnancies'])]
class Doctor extends Model
{
    /** @use HasFactory<DoctorFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'handles_pregnancies' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Service, $this>
     */
    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    /**
     * @return HasMany<DoctorSchedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(DoctorSchedule::class)->orderBy('day_of_week')->orderBy('start_time');
    }

    /**
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * @return HasMany<QueueEntry, $this>
     */
    public function queueEntries(): HasMany
    {
        return $this->hasMany(QueueEntry::class);
    }

    /**
     * @return HasMany<Visit, $this>
     */
    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    /**
     * Money collected for this doctor's patients (revenue by doctor).
     *
     * @return HasManyThrough<Payment, QueueEntry, $this>
     */
    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(Payment::class, QueueEntry::class);
    }

    /**
     * This doctor's parts of split incomes and expenses.
     *
     * @return HasMany<DoctorShare, $this>
     */
    public function shares(): HasMany
    {
        return $this->hasMany(DoctorShare::class);
    }

    /**
     * @param  Builder<Doctor>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * The id of the only active doctor, or null when there are none or several (forms then ask the user to choose).
     */
    public static function onlyActiveId(): ?int
    {
        $doctorIds = self::query()->active()->limit(2)->pluck('id');

        return $doctorIds->count() === 1 ? (int) $doctorIds->first() : null;
    }

    /**
     * Whether the given time range on the given date falls entirely inside one of the doctor's shifts.
     */
    public function worksDuring(Carbon $date, string $startTime, string $endTime): bool
    {
        return $this->schedules()
            ->where('day_of_week', $date->dayOfWeek)
            ->where('start_time', '<=', $startTime)
            ->where('end_time', '>=', $endTime)
            ->exists();
    }
}
