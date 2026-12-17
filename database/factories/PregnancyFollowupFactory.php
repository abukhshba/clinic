<?php

namespace Database\Factories;

use App\Models\Pregnancy;
use App\Models\PregnancyFollowup;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PregnancyFollowup>
 */
class PregnancyFollowupFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pregnancy_id' => Pregnancy::factory(),
            'visit_id' => Visit::factory(),
            'followup_date' => today(),
            'blood_pressure' => '120/80',
            'weight' => '68.50',
            'symptoms' => null,
            'notes' => fake()->sentence(),
        ];
    }
}
