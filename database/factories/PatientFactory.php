<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '01'.fake()->numerify('#########'),
            'gender' => fake()->randomElement(Gender::cases()),
            'date_of_birth' => fake()->optional()->dateTimeBetween('-60 years', '-1 month'),
            'address' => fake()->optional()->address(),
            'notes' => null,
        ];
    }
}
