<?php

namespace App;

enum EitaaMessageStatus
{
    case Pending;
    case Sent;
    case Failed;

    public function value(): string
    {
        return match ($this) {
            self::Pending => 'pending',
            self::Sent => 'sent',
            self::Failed => 'failed',
        };
    }
}
