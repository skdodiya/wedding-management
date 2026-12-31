<?php

namespace Database\Factories;

use App\Models\CashAccount;
use App\Models\CashReceipt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashReceipt>
 */
class CashReceiptFactory extends Factory
{
    public function definition(): array
    {
        return [
            'cash_account_id' => CashAccount::factory(),
            'amount' => '50000.00',
            'received_on' => now()->toDateString(),
            'notes' => null,
        ];
    }
}
