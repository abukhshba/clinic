<?php

namespace Database\Factories;

use App\Models\Doctor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Doctor>
 */
class DoctorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Dr. '.fake()->name(),
            'specialty' => fake()->randomElement(['Obstetrics & Gynecology', 'Pediatrics']),
            'phone' => null,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /**
     * An OB/GYN who follows pregnancies.
     */
    public function handlesPregnancies(): static
    {
        return $this->state(['handles_pregnancies' => true]);
    }

    /**
     * Give the doctor a shift every day of the week.
     */
    public function workingEveryDay(string $from = '09:00:00', string $to = '21:00:00'): static
    {
        return $this->afterCreating(function (Doctor $doctor) use ($from, $to): void {
            foreach (range(0, 6) as $day) {
                $doctor->schedules()->create(['day_of_week' => $day, 'start_time' => $from, 'end_time' => $to]);
            }
        });
    }
}
