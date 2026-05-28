<?php

namespace App\Policies;

use App\Models\EitaaConversation;
use App\Models\User;

class EitaaConversationPolicy
{
    public function view(User $user, EitaaConversation $eitaaConversation): bool
    {
        return $eitaaConversation->account?->user_id === $user->id;
    }

    public function update(User $user, EitaaConversation $eitaaConversation): bool
    {
        return $this->view($user, $eitaaConversation);
    }
}
