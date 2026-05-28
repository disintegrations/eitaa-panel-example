<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

function eitaaCredentialsTestEnvPath(): string
{
    return storage_path('framework/testing/eitaa-credentials-'.Str::uuid().'.env');
}

test('it writes eitaa credentials and fills default gateway settings', function (): void {
    $envPath = eitaaCredentialsTestEnvPath();

    File::ensureDirectoryExists(dirname($envPath));
    File::put($envPath, "APP_NAME=Laravel\n");

    try {
        $this->artisan('eitaa:configure', [
            '--api-id' => '12345',
            '--api-hash' => 'hash-value',
            '--env-file' => $envPath,
            '--no-config-clear' => true,
        ])
            ->expectsOutputToContain('Eitaa API credentials configured.')
            ->assertExitCode(0);

        expect(File::get($envPath))
            ->toContain('EITAA_API_ID=12345')
            ->toContain('EITAA_API_HASH=hash-value')
            ->toContain('EITAA_GATEWAY_ENDPOINT=https://sajad.eitaa.ir/eitaa/')
            ->toContain('EITAA_LAYER=133')
            ->toContain('EITAA_DEFAULT_IMEI=00__web')
            ->toContain('EITAA_TIMEOUT=30');
    } finally {
        File::delete($envPath);
    }
});

test('it preserves existing values when no replacement option is supplied', function (): void {
    $envPath = eitaaCredentialsTestEnvPath();

    File::ensureDirectoryExists(dirname($envPath));
    File::put($envPath, implode(PHP_EOL, [
        'EITAA_API_ID=111',
        'EITAA_API_HASH=old-hash',
        'EITAA_GATEWAY_ENDPOINT=https://custom.example/eitaa/',
        '',
    ]));

    try {
        $this->artisan('eitaa:configure', [
            '--env-file' => $envPath,
            '--no-config-clear' => true,
        ])
            ->expectsOutputToContain('Eitaa API credentials configured.')
            ->assertExitCode(0);

        expect(File::get($envPath))
            ->toContain('EITAA_API_ID=111')
            ->toContain('EITAA_API_HASH=old-hash')
            ->toContain('EITAA_GATEWAY_ENDPOINT=https://custom.example/eitaa/')
            ->toContain('EITAA_LAYER=133');
    } finally {
        File::delete($envPath);
    }
});

test('it uses telegram web defaults without credential flags', function (): void {
    $envPath = eitaaCredentialsTestEnvPath();
    $apiId = getenv('EITAA_API_ID');
    $apiHash = getenv('EITAA_API_HASH');

    File::ensureDirectoryExists(dirname($envPath));
    File::put($envPath, "APP_NAME=Laravel\n");
    putenv('EITAA_API_ID');
    putenv('EITAA_API_HASH');

    try {
        $this->artisan('eitaa:configure', [
            '--env-file' => $envPath,
            '--no-config-clear' => true,
        ])
            ->expectsOutputToContain('Eitaa API credentials configured.')
            ->assertExitCode(0);

        expect(File::get($envPath))
            ->toContain('EITAA_API_ID=2496')
            ->toContain('EITAA_API_HASH=8da85b0d5bfe62527e5b244c209159c3');
    } finally {
        File::delete($envPath);

        $apiId === false ? putenv('EITAA_API_ID') : putenv("EITAA_API_ID={$apiId}");
        $apiHash === false ? putenv('EITAA_API_HASH') : putenv("EITAA_API_HASH={$apiHash}");
    }
});
