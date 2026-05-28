<?php

namespace Database\Factories;

use App\Models\EitaaAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EitaaAccount>
 */
class EitaaAccountFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'eitaa_user_id' => (string) fake()->unique()->numberBetween(100000, 999999999),
            'access_hash' => (string) fake()->unique()->randomNumber(8),
            'phone' => '989'.fake()->unique()->numerify('#########'),
            'username' => fake()->unique()->userName(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'token' => fake()->sha256(),
            'imei' => '989'.fake()->numerify('#########').'__web',
            'status' => 'connected',
            'token_refreshed_at' => now(),
        ];
    }
}
