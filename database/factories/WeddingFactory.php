<?php

namespace Database\Factories;

use App\Models\Family;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Wedding>
 */
class WeddingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'family_id' => Family::factory(),
            'bride_name' => 'Priya',
            'groom_name' => 'Rahul',
            'wedding_date' => now()->addMonths(2)->toDateString(),
            'venue' => 'Shree Hall',
            'address' => 'Ahmedabad',
            'description' => 'Family wedding',
            'contact_details' => '9876543210',
        ];
    }
}
