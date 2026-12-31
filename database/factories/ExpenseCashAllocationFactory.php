<?php

namespace Database\Factories;

use App\Models\CashReceipt;
use App\Models\Expense;
use App\Models\ExpenseCashAllocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExpenseCashAllocation>
 */
class ExpenseCashAllocationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'expense_id' => Expense::factory(),
            'cash_receipt_id' => CashReceipt::factory(),
            'amount' => '1000.00',
        ];
    }
}
