<?php

namespace App;

enum EitaaLoginAttemptStatus
{
    case CodeSent;
    case SignupRequired;
    case Completed;
    case Expired;

    public function value(): string
    {
        return match ($this) {
            self::CodeSent => 'code_sent',
            self::SignupRequired => 'signup_required',
            self::Completed => 'completed',
            self::Expired => 'expired',
        };
    }
}
