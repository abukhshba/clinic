<?php

namespace Database\Factories;

use App\Enums\QueueStatus;
use App\Enums\VisitStatus;
use App\Models\QueueEntry;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A completed visit with its completed queue entry.
 *
 * @extends Factory<Visit>
 */
class VisitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'queue_entry_id' => QueueEntry::factory()->state([
                'status' => QueueStatus::Completed,
                'checked_in_at' => now()->subMinutes(40),
                'consultation_started_at' => now()->subMinutes(20),
                'consultation_completed_at' => now(),
            ]),
            'patient_id' => fn (array $attributes) => QueueEntry::query()->whereKey($attributes['queue_entry_id'])->value('patient_id'),
            'doctor_id' => fn (array $attributes) => QueueEntry::query()->whereKey($attributes['queue_entry_id'])->value('doctor_id'),
            'visit_type' => null,
            'notes' => fake()->sentence(),
            'started_at' => now()->subMinutes(20),
            'completed_at' => now(),
            'status' => VisitStatus::Completed,
        ];
    }
}
