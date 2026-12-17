<?php

namespace App\Services;

use App\Enums\PregnancyStatus;
use App\Enums\VisitStatus;
use App\Models\Patient;
use App\Models\Pregnancy;
use App\Models\PregnancyFollowup;
use App\Models\Visit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Single source of truth for pregnancy records and their follow-ups.
 */
class PregnancyService
{
    /**
     * Open a new pregnancy. Earlier pregnancies are never touched; an ongoing one must be closed first.
     *
     * @param  array<string, mixed>  $data  last_menstrual_period, pregnancy_start_date, expected_delivery_date, notes
     *
     * @throws ValidationException
     */
    public function start(Patient $patient, array $data, ?int $doctorId = null): Pregnancy
    {
        $details = $this->validateDetails($data);

        return DB::transaction(function () use ($patient, $details, $doctorId): Pregnancy {
            // Serialises "start pregnancy" for the same patient so two clicks cannot open two ongoing pregnancies.
            $patient = Patient::query()->whereKey($patient->id)->lockForUpdate()->firstOrFail();

            if (! $patient->canHavePregnancies()) {
                throw ValidationException::withMessages(['last_menstrual_period' => __('pregnancies.errors.not_applicable')]);
            }

            if ($patient->ongoingPregnancy()->exists()) {
                throw ValidationException::withMessages(['last_menstrual_period' => __('pregnancies.errors.already_ongoing')]);
            }

            return $patient->pregnancies()->create([
                ...$details,
                'doctor_id' => $doctorId,
                'status' => PregnancyStatus::Ongoing,
            ]);
        });
    }

    /**
     * Correct the dates or notes of a pregnancy.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function update(Pregnancy $pregnancy, array $data): Pregnancy
    {
        $pregnancy->update($this->validateDetails($data));

        return $pregnancy;
    }

    /**
     * End an ongoing pregnancy as completed (delivered) or cancelled (e.g. miscarriage). The record and its follow-ups are kept.
     *
     * @throws ValidationException
     */
    public function close(Pregnancy $pregnancy, PregnancyStatus $status, ?string $notes = null): Pregnancy
    {
        if ($status === PregnancyStatus::Ongoing) {
            throw ValidationException::withMessages(['status' => __('pregnancies.errors.invalid_status')]);
        }

        if (! $pregnancy->isOngoing()) {
            throw ValidationException::withMessages(['status' => __('pregnancies.errors.not_ongoing')]);
        }

        $pregnancy->update([
            'status' => $status,
            'notes' => filled($notes) ? $notes : $pregnancy->notes,
        ]);

        return $pregnancy;
    }

    /**
     * Record a pregnancy check during the patient's current (in-progress) visit.
     *
     * @param  array<string, mixed>  $data  followup_date, blood_pressure, weight, symptoms, notes
     *
     * @throws ValidationException
     */
    public function addFollowup(Pregnancy $pregnancy, Visit $visit, array $data): PregnancyFollowup
    {
        $details = $this->validateFollowup($data, $visit);

        if (! $pregnancy->isOngoing()) {
            throw ValidationException::withMessages(['followup_date' => __('pregnancies.errors.not_ongoing')]);
        }

        if ($visit->patient_id !== $pregnancy->patient_id) {
            throw ValidationException::withMessages(['followup_date' => __('pregnancies.errors.visit_of_other_patient')]);
        }

        if ($visit->status !== VisitStatus::InProgress) {
            throw ValidationException::withMessages(['followup_date' => __('pregnancies.errors.visit_not_in_progress')]);
        }

        if ($pregnancy->followups()->where('visit_id', $visit->id)->exists()) {
            throw ValidationException::withMessages(['followup_date' => __('pregnancies.errors.followup_exists')]);
        }

        return $pregnancy->followups()->create([...$details, 'visit_id' => $visit->id]);
    }

    /**
     * Correct a follow-up (its pregnancy and visit never change).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function updateFollowup(PregnancyFollowup $followup, array $data): PregnancyFollowup
    {
        $followup->update($this->validateFollowup($data, $followup->visit));

        return $followup;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{last_menstrual_period: ?string, pregnancy_start_date: ?string, expected_delivery_date: string, notes: ?string}
     *
     * @throws ValidationException
     */
    private function validateDetails(array $data): array
    {
        $validated = Validator::make($data, [
            'last_menstrual_period' => ['nullable', 'date', 'before_or_equal:today', 'required_without:expected_delivery_date'],
            'pregnancy_start_date' => ['nullable', 'date', 'before_or_equal:today'],
            'expected_delivery_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ], [
            'last_menstrual_period.required_without' => __('pregnancies.errors.lmp_or_edd'),
        ])->validate();

        $lmp = filled($validated['last_menstrual_period'] ?? null) ? Carbon::parse($validated['last_menstrual_period']) : null;
        $edd = filled($validated['expected_delivery_date'] ?? null)
            ? Carbon::parse($validated['expected_delivery_date'])
            : $lmp?->copy()->addDays(Pregnancy::GESTATION_DAYS);

        if ($edd === null) {
            throw ValidationException::withMessages(['last_menstrual_period' => __('pregnancies.errors.lmp_or_edd')]);
        }

        return [
            'last_menstrual_period' => $lmp?->toDateString(),
            'pregnancy_start_date' => filled($validated['pregnancy_start_date'] ?? null) ? Carbon::parse($validated['pregnancy_start_date'])->toDateString() : null,
            'expected_delivery_date' => $edd->toDateString(),
            'notes' => $validated['notes'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function validateFollowup(array $data, Visit $visit): array
    {
        $validated = Validator::make($data, [
            'followup_date' => ['nullable', 'date', 'before_or_equal:today'],
            // e.g. 120/80
            'blood_pressure' => ['nullable', 'string', 'regex:/^\d{2,3}\/\d{2,3}$/'],
            'weight' => ['nullable', 'numeric', 'min:1', 'max:400'],
            'symptoms' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ], [
            'blood_pressure.regex' => __('pregnancies.errors.blood_pressure_format'),
        ])->validate();

        return [
            ...$validated,
            'followup_date' => filled($validated['followup_date'] ?? null)
                ? Carbon::parse($validated['followup_date'])->toDateString()
                : $visit->started_at->toDateString(),
        ];
    }
}
