<?php

namespace Database\Factories;

use App\Models\EitaaAccount;
use App\Models\EitaaContact;
use App\Models\EitaaConversation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EitaaConversation>
 */
class EitaaConversationFactory extends Factory
{
    public function definition(): array
    {
        $account = EitaaAccount::factory();

        return [
            'eitaa_account_id' => $account,
            'eitaa_contact_id' => EitaaContact::factory()->for($account, 'account'),
            'peer_type' => 'user',
            'peer_id' => (string) fake()->unique()->numberBetween(100000, 999999999),
            'access_hash' => (string) fake()->unique()->randomNumber(8),
            'title' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'unread_count' => 0,
            'last_message_preview' => fake()->sentence(),
            'last_message_at' => now(),
            'synced_at' => now(),
        ];
    }
}
