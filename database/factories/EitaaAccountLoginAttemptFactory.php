<?php

namespace Database\Factories;

use App\Models\EitaaAccountLoginAttempt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EitaaAccountLoginAttempt>
 */
class EitaaAccountLoginAttemptFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'phone' => '989'.fake()->unique()->numerify('#########'),
            'phone_code_hash' => fake()->sha1(),
            'imei' => fake()->uuid().'__web',
            'status' => 'code_sent',
            'expires_at' => now()->addMinutes(10),
        ];
    }
}
