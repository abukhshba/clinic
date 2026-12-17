<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Expense;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'description' => fake()->sentence(3),
            'amount' => '500.00',
            'category' => fake()->randomElement(['Rent', 'Utilities', 'Medical supplies']),
            'expense_date' => today(),
            'payment_method' => PaymentMethod::Cash,
            'notes' => null,
            'created_by' => null,
        ];
    }
}
