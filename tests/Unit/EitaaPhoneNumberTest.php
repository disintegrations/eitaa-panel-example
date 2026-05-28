<?php

use App\Services\Eitaa\EitaaPhoneNumber;

it('normalizes iranian phone numbers for eitaa', function (string $input): void {
    expect((new EitaaPhoneNumber)->normalize($input))->toBe('989123456789');
})->with([
    'local' => '09123456789',
    'country code' => '989123456789',
    'plus country code' => '+98 912 345 6789',
    'international prefix' => '0098 912 345 6789',
]);

it('rejects invalid phone numbers', function (): void {
    (new EitaaPhoneNumber)->normalize('123');
})->throws(InvalidArgumentException::class);
