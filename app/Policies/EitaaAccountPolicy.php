<?php

namespace App\Policies;

use App\Models\EitaaAccount;
use App\Models\User;

class EitaaAccountPolicy
{
    public function view(User $user, EitaaAccount $eitaaAccount): bool
    {
        return $eitaaAccount->user_id === $user->id;
    }

    public function update(User $user, EitaaAccount $eitaaAccount): bool
    {
        return $this->view($user, $eitaaAccount);
    }

    public function delete(User $user, EitaaAccount $eitaaAccount): bool
    {
        return $this->view($user, $eitaaAccount);
    }
}
