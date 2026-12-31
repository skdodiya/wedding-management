<?php

namespace Database\Factories;

use App\Models\Expense;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'wedding_id' => Wedding::factory(),
            'expense_type' => 'general',
            'name' => 'Photography',
            'total_deal_amount' => '150000.00',
            'expense_date' => now()->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
            'payment_status' => 'unpaid',
        ];
    }
}
