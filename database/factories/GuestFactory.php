<?php

namespace Database\Factories;

use App\Models\Guest;
use App\Models\Wedding;
use App\Support\PhoneNormalizer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guest>
 */
class GuestFactory extends Factory
{
    public function definition(): array
    {
        $mobile = '98'.fake()->unique()->numerify('########');

        return [
            'wedding_id' => Wedding::factory(),
            'name' => fake()->name(),
            'invitation_name' => 'શ્રી '.fake()->firstName().' તથા પરિવાર',
            'mobile' => $mobile,
            'mobile_normalized' => PhoneNormalizer::normalize($mobile),
            'family_group' => fake()->lastName(),
            'address' => fake()->city(),
        ];
    }
}
