<?php

namespace Database\Factories;

use App\Models\CashAccount;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashAccount>
 */
class CashAccountFactory extends Factory
{
    public function definition(): array
    {
        return [
            'wedding_id' => Wedding::factory(),
            'giver_name' => 'Mineshbhai',
            'holder_user_id' => User::factory(),
            'notes' => null,
        ];
    }
}
