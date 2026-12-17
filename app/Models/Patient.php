<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\PregnancyStatus;
use App\Enums\VisitStatus;
use Carbon\CarbonInterface;
use Database\Factories\PatientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $phone
 * @property Gender|null $gender
 * @property Carbon|null $date_of_birth
 * @property string|null $address
 * @property string|null $notes Reception notes.
 * @property string|null $medical_history Doctors only: chronic conditions, allergies, birth history...
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'phone', 'gender', 'date_of_birth', 'address', 'notes', 'medical_history'])]
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'date_of_birth' => 'date',
        ];
    }

    /**
     * Keep only digits and a leading "+", so "010 1234-5678" and "01012345678" match when searching.
     */
    public static function normalizePhone(string $phone): string
    {
        $phone = trim($phone);
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        return (str_starts_with($phone, '+') ? '+' : '').$digits;
    }

    /**
     * Human-readable age such as "2 years 3 months" (months matter for pediatrics).
     */
    public function ageLabel(): ?string
    {
        return $this->date_of_birth?->diffForHumans(syntax: CarbonInterface::DIFF_ABSOLUTE, parts: 2);
    }

    /**
     * @return Attribute<string, string>
     */
    protected function phone(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => self::normalizePhone($value));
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
     * Every pregnancy, newest first.
     *
     * @return HasMany<Pregnancy, $this>
     */
    public function pregnancies(): HasMany
    {
        return $this->hasMany(Pregnancy::class)->latest('id');
    }

    /**
     * Every pregnancy follow-up of every pregnancy.
     *
     * @return HasManyThrough<PregnancyFollowup, Pregnancy, $this>
     */
    public function pregnancyFollowups(): HasManyThrough
    {
        return $this->hasManyThrough(PregnancyFollowup::class, Pregnancy::class);
    }

    /**
     * The visit currently in progress for this patient that the user may write in (their own, or any for admins).
     */
    public function currentVisitFor(User $user): ?Visit
    {
        return $this->visits()
            ->where('status', VisitStatus::InProgress)
            ->scopes(['visibleTo' => [$user]])
            ->latest('started_at')
            ->first();
    }

    /**
     * The current pregnancy, if any. PregnancyService allows only one ongoing pregnancy at a time.
     *
     * @return HasOne<Pregnancy, $this>
     */
    public function ongoingPregnancy(): HasOne
    {
        return $this->hasOne(Pregnancy::class)->where('status', PregnancyStatus::Ongoing)->latestOfMany();
    }

    /**
     * Pregnancy records only make sense for patients not recorded as male.
     */
    public function canHavePregnancies(): bool
    {
        return $this->gender !== Gender::Male;
    }

    /**
     * Whether the patient has ever been booked with or checked in for the given doctor (walk-ins included).
     */
    public function isPatientOf(int $doctorId): bool
    {
        return $this->appointments()->where('doctor_id', $doctorId)->exists()
            || $this->queueEntries()->where('doctor_id', $doctorId)->exists();
    }

    /**
     * Whether the patient has any appointment or queue history (and so must not be deleted).
     */
    public function hasHistory(): bool
    {
        return $this->appointments()->exists() || $this->queueEntries()->exists() || $this->pregnancies()->exists();
    }

    /**
     * Front desk sees every patient; a doctor only patients booked with or checked in for them; anyone else nothing.
     *
     * @param  Builder<Patient>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->managesFrontDesk()) {
            return;
        }

        if ($user->isDoctor() && $user->doctor_id !== null) {
            $query->where(fn (Builder $query) => $query
                ->whereHas('appointments', fn (Builder $query) => $query->where('doctor_id', $user->doctor_id))
                ->orWhereHas('queueEntries', fn (Builder $query) => $query->where('doctor_id', $user->doctor_id)));

            return;
        }

        $query->whereRaw('1 = 0');
    }
}
