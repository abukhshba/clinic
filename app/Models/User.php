<?php

namespace App\Models;

use App\Enums\Locale;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property UserRole|null $role
 * @property Locale $locale
 * @property int|null $doctor_id
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'role', 'locale', 'doctor_id'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    protected $attributes = [
        'locale' => 'ar',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'role' => UserRole::class,
            'locale' => Locale::class,
        ];
    }

    /**
     * The doctor record a doctor account works as. Null for admins and receptionists.
     *
     * @return BelongsTo<Doctor, $this>
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isDoctor(): bool
    {
        return $this->role === UserRole::Doctor;
    }

    /**
     * A doctor account whose doctor follows pregnancies (OB/GYN).
     */
    public function handlesPregnancies(): bool
    {
        return $this->isDoctor() && $this->doctor?->handles_pregnancies === true;
    }

    /**
     * Admins and receptionists run the front desk (patients, appointments) for every doctor.
     */
    public function managesFrontDesk(): bool
    {
        return in_array($this->role, [UserRole::Admin, UserRole::Receptionist], true);
    }

    /**
     * Whether this user works as the given doctor. A doctor account without a linked doctor record works as nobody.
     */
    public function worksAs(int $doctorId): bool
    {
        return $this->isDoctor() && $this->doctor_id !== null && $this->doctor_id === $doctorId;
    }

    /**
     * Only users an admin has given a role can open the dashboard.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->role !== null;
    }
}
