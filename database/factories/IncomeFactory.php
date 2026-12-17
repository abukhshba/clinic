<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Income;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Income>
 */
class IncomeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'description' => fake()->sentence(3),
            'amount' => '1000.00',
            'category' => null,
            'income_date' => today(),
            'payment_method' => PaymentMethod::Cash,
            'notes' => null,
            'created_by' => null,
        ];
    }
}
