<?php

namespace Database\Factories;

use App\Models\EitaaConversation;
use App\Models\EitaaMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EitaaMessage>
 */
class EitaaMessageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'eitaa_conversation_id' => EitaaConversation::factory(),
            'eitaa_message_id' => fake()->unique()->numberBetween(1, 1000000),
            'sender_eitaa_user_id' => (string) fake()->numberBetween(100000, 999999999),
            'outgoing' => fake()->boolean(),
            'body' => fake()->sentence(),
            'status' => 'sent',
            'sent_at' => now(),
        ];
    }
}
