<?php

namespace App\Services\Eitaa;

use Illuminate\Support\Str;
use InvalidArgumentException;

class EitaaPhoneNumber
{
    public function normalize(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        $digits = Str::of($digits)
            ->ltrim('0')
            ->toString();

        if ($digits === '') {
            throw new InvalidArgumentException('The phone number is invalid.');
        }

        if (! str_starts_with($digits, '98')) {
            $digits = '98'.$digits;
        }

        if (! preg_match('/^98\d{10}$/', $digits)) {
            throw new InvalidArgumentException('The phone number must be an Iranian mobile number.');
        }

        return $digits;
    }

    public function imeiFor(string $normalizedPhone): string
    {
        return $normalizedPhone.'__web';
    }
}
