<?php

namespace Database\Factories;

use App\Models\EitaaAccount;
use App\Models\EitaaContact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EitaaContact>
 */
class EitaaContactFactory extends Factory
{
    public function definition(): array
    {
        return [
            'eitaa_account_id' => EitaaAccount::factory(),
            'eitaa_user_id' => (string) fake()->unique()->numberBetween(100000, 999999999),
            'access_hash' => (string) fake()->unique()->randomNumber(8),
            'phone' => '989'.fake()->unique()->numerify('#########'),
            'username' => fake()->unique()->userName(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'is_self' => false,
            'is_contact' => true,
            'is_mutual_contact' => false,
        ];
    }
}
