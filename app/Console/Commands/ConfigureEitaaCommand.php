<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

#[Signature('eitaa:configure
    {--api-id= : Override the default Telegram Web API ID}
    {--api-hash= : Override the default Telegram Web API hash}
    {--endpoint= : Eitaa gateway endpoint}
    {--layer= : Eitaa TL layer}
    {--default-imei= : Default IMEI used for unauthenticated gateway requests}
    {--timeout= : Gateway HTTP timeout in seconds}
    {--schema-path= : Absolute path to a custom TL schema}
    {--login-code-ttl= : Login code lifetime in minutes}
    {--conversation-poll-seconds= : Conversation polling interval in seconds}
    {--app-build-version= : Eitaa app build version sent during auth}
    {--app-device-model= : Eitaa device model sent during auth}
    {--app-system-version= : Eitaa system version sent during auth}
    {--app-version= : Eitaa app version sent during auth}
    {--app-lang-code= : Eitaa language code sent during auth}
    {--app-sign= : Eitaa app sign sent during auth}
    {--env-file= : Dotenv file to update}
    {--no-config-clear : Do not clear Laravel cached configuration after writing credentials}')]
#[Description('Configure Eitaa API credentials and gateway defaults in the dotenv file')]
class ConfigureEitaaCommand extends Command
{
    /**
     * @var array<string, string>
     */
    private const DEFAULT_VALUES = [
        'EITAA_API_ID' => '2496',
        'EITAA_API_HASH' => '8da85b0d5bfe62527e5b244c209159c3',
        'EITAA_GATEWAY_ENDPOINT' => 'https://sajad.eitaa.ir/eitaa/',
        'EITAA_LAYER' => '133',
        'EITAA_DEFAULT_IMEI' => '00__web',
        'EITAA_TIMEOUT' => '30',
        'EITAA_LOGIN_CODE_TTL_MINUTES' => '10',
        'EITAA_CONVERSATION_POLL_SECONDS' => '10',
        'EITAA_APP_BUILD_VERSION' => '1',
        'EITAA_APP_DEVICE_MODEL' => 'Web',
        'EITAA_APP_SYSTEM_VERSION' => 'Laravel',
        'EITAA_APP_VERSION' => '1.0.0',
        'EITAA_APP_LANG_CODE' => 'fa',
        'EITAA_APP_SIGN' => '',
    ];

    /**
     * @var array<string, string>
     */
    private const OPTIONS = [
        'EITAA_API_ID' => 'api-id',
        'EITAA_API_HASH' => 'api-hash',
        'EITAA_GATEWAY_ENDPOINT' => 'endpoint',
        'EITAA_LAYER' => 'layer',
        'EITAA_DEFAULT_IMEI' => 'default-imei',
        'EITAA_TIMEOUT' => 'timeout',
        'EITAA_SCHEMA_PATH' => 'schema-path',
        'EITAA_LOGIN_CODE_TTL_MINUTES' => 'login-code-ttl',
        'EITAA_CONVERSATION_POLL_SECONDS' => 'conversation-poll-seconds',
        'EITAA_APP_BUILD_VERSION' => 'app-build-version',
        'EITAA_APP_DEVICE_MODEL' => 'app-device-model',
        'EITAA_APP_SYSTEM_VERSION' => 'app-system-version',
        'EITAA_APP_VERSION' => 'app-version',
        'EITAA_APP_LANG_CODE' => 'app-lang-code',
        'EITAA_APP_SIGN' => 'app-sign',
    ];

    /**
     * @var array<string, string>
     */
    private const INTEGER_KEYS = [
        'EITAA_API_ID' => 'API ID',
        'EITAA_LAYER' => 'TL layer',
        'EITAA_TIMEOUT' => 'HTTP timeout',
        'EITAA_LOGIN_CODE_TTL_MINUTES' => 'login code TTL',
        'EITAA_CONVERSATION_POLL_SECONDS' => 'conversation poll seconds',
        'EITAA_APP_BUILD_VERSION' => 'app build version',
    ];

    /**
     * Execute the console command.
     */
    public function handle(Filesystem $files): int
    {
        $envPath = $this->envPath();
        $this->ensureEnvFileExists($files, $envPath);

        $contents = $files->get($envPath);
        $currentValues = $this->parseEnvValues($contents);
        $values = $this->configurationValues($currentValues);
        $missingCredentials = $this->missingCredentials($values);

        if ($missingCredentials !== []) {
            $this->components->error('Missing '.implode(' and ', $missingCredentials).'. Pass --api-id and --api-hash or export them before running this command.');

            return self::FAILURE;
        }

        if ($validationError = $this->validateValues($values)) {
            $this->components->error($validationError);

            return self::FAILURE;
        }

        $files->put($envPath, $this->writeEnvValues($contents, $values));

        if (! $this->option('no-config-clear')) {
            $this->callSilent('config:clear');
        }

        $this->components->info('Eitaa API credentials configured.');
        $this->line('Updated: '.$envPath);

        return self::SUCCESS;
    }

    private function envPath(): string
    {
        $path = $this->option('env-file');

        if ($this->hasOptionValue($path)) {
            return str_starts_with((string) $path, DIRECTORY_SEPARATOR)
                ? (string) $path
                : base_path((string) $path);
        }

        return base_path('.env');
    }

    private function ensureEnvFileExists(Filesystem $files, string $envPath): void
    {
        if ($files->exists($envPath)) {
            return;
        }

        $files->ensureDirectoryExists(dirname($envPath));
        $examplePath = base_path('.env.example');

        if ($files->exists($examplePath)) {
            $files->copy($examplePath, $envPath);

            return;
        }

        $files->put($envPath, '');
    }

    /**
     * @return array<string, string>
     */
    private function parseEnvValues(string $contents): array
    {
        $values = [];

        foreach (preg_split('/\R/', $contents) ?: [] as $line) {
            if (! preg_match('/^\s*([A-Z0-9_]+)\s*=\s*(.*)$/', $line, $matches)) {
                continue;
            }

            $values[$matches[1]] = $this->normalizeEnvValue($matches[2]);
        }

        return $values;
    }

    /**
     * @param  array<string, string>  $currentValues
     * @return array<string, string>
     */
    private function configurationValues(array $currentValues): array
    {
        $values = [];

        foreach (self::OPTIONS as $key => $option) {
            $value = $this->optionValue($option)
                ?? $this->filledArrayValue($currentValues, $key)
                ?? $this->environmentValue($key)
                ?? self::DEFAULT_VALUES[$key]
                ?? null;

            if ($value !== null) {
                $values[$key] = $value;
            }
        }

        return $values;
    }

    private function optionValue(string $option): ?string
    {
        $value = $this->option($option);

        return $this->hasOptionValue($value) ? (string) $value : null;
    }

    /**
     * @param  array<string, string>  $values
     */
    private function filledArrayValue(array $values, string $key): ?string
    {
        return filled($values[$key] ?? null) ? $values[$key] : null;
    }

    private function environmentValue(string $key): ?string
    {
        $value = getenv($key);

        return $this->hasOptionValue($value) ? (string) $value : null;
    }

    private function hasOptionValue(mixed $value): bool
    {
        return $value !== null && $value !== false && $value !== '';
    }

    /**
     * @param  array<string, string>  $values
     * @return list<string>
     */
    private function missingCredentials(array $values): array
    {
        return array_values(array_filter([
            filled($values['EITAA_API_ID'] ?? null) ? null : 'EITAA_API_ID',
            filled($values['EITAA_API_HASH'] ?? null) ? null : 'EITAA_API_HASH',
        ]));
    }

    /**
     * @param  array<string, string>  $values
     */
    private function validateValues(array $values): ?string
    {
        foreach (self::INTEGER_KEYS as $key => $label) {
            if (! ctype_digit($values[$key] ?? '') || (int) $values[$key] < 1) {
                return "The {$label} must be a positive integer.";
            }
        }

        if (! filter_var($values['EITAA_GATEWAY_ENDPOINT'], FILTER_VALIDATE_URL)) {
            return 'The Eitaa gateway endpoint must be a valid URL.';
        }

        return null;
    }

    /**
     * @param  array<string, string>  $values
     */
    private function writeEnvValues(string $contents, array $values): string
    {
        $lines = preg_split('/\R/', $contents) ?: [];
        $written = [];

        foreach ($lines as $index => $line) {
            if (! preg_match('/^\s*([A-Z0-9_]+)\s*=/', $line, $matches)) {
                continue;
            }

            $key = $matches[1];

            if (array_key_exists($key, $values)) {
                $lines[$index] = $key.'='.$this->formatEnvValue($values[$key]);
                $written[$key] = true;
            }
        }

        $missingValues = array_diff_key($values, $written);

        if ($missingValues !== []) {
            if ($lines !== [] && trim((string) end($lines)) !== '') {
                $lines[] = '';
            }

            $lines[] = '# Eitaa';

            foreach ($missingValues as $key => $value) {
                $lines[] = $key.'='.$this->formatEnvValue($value);
            }
        }

        return rtrim(implode(PHP_EOL, $lines), PHP_EOL).PHP_EOL;
    }

    private function normalizeEnvValue(string $value): string
    {
        $value = trim($value);

        if (str_starts_with($value, '"') && str_ends_with($value, '"')) {
            return str_replace(['\\"', '\\\\'], ['"', '\\'], substr($value, 1, -1));
        }

        if (str_starts_with($value, "'") && str_ends_with($value, "'")) {
            return substr($value, 1, -1);
        }

        return trim(preg_replace('/\s+#.*$/', '', $value) ?? $value);
    }

    private function formatEnvValue(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (preg_match('/^[A-Za-z0-9_:.\/@+-]+$/', $value)) {
            return $value;
        }

        return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
    }
}
