<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Models\QueueEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Full payment of a queue entry, in cash.
 *
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'queue_entry_id' => QueueEntry::factory(),
            'amount' => fn (array $attributes) => QueueEntry::query()->whereKey($attributes['queue_entry_id'])->value('amount'),
            'payment_method' => PaymentMethod::Cash,
            'paid_at' => now(),
            'received_by' => null,
            'notes' => null,
        ];
    }
}
