<?php

namespace Database\Factories;

use App\Enums\QueueStatus;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\QueueEntry;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds rows directly for tests and seeding; real check-ins go through App\Services\QueueService.
 *
 * @extends Factory<QueueEntry>
 */
class QueueEntryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'doctor_id' => Doctor::factory(),
            'appointment_id' => null,
            // The service belongs to the same doctor as the entry.
            'service_id' => fn (array $attributes) => Service::factory()->create(['doctor_id' => $attributes['doctor_id']]),
            'queue_date' => today()->toDateString(),
            'queue_number' => fn (array $attributes) => QueueEntry::query()
                ->where('doctor_id', $attributes['doctor_id'])
                ->whereDate('queue_date', $attributes['queue_date'])
                ->max('queue_number') + 1,
            'checked_in_at' => now(),
            'status' => QueueStatus::Waiting,
            'amount' => '200.00',
            'notes' => null,
        ];
    }
}
