<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Enums\PregnancyStatus;
use App\Models\Patient;
use App\Models\Pregnancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An ongoing pregnancy of about 12 weeks.
 *
 * @extends Factory<Pregnancy>
 */
class PregnancyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $lmp = today()->subWeeks(12);

        return [
            'patient_id' => Patient::factory()->state(['gender' => Gender::Female]),
            'doctor_id' => null,
            'last_menstrual_period' => $lmp,
            'pregnancy_start_date' => null,
            'expected_delivery_date' => $lmp->copy()->addDays(Pregnancy::GESTATION_DAYS),
            'status' => PregnancyStatus::Ongoing,
            'notes' => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(['status' => PregnancyStatus::Completed]);
    }
}
