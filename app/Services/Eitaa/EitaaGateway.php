<?php

namespace App\Services\Eitaa;

use App\Models\EitaaAccount;
use App\Models\EitaaAccountLoginAttempt;
use Illuminate\Validation\ValidationException;
use Disintegrations\EitaaSerializer\EitaaGatewayClient;

class EitaaGateway
{
    public function __construct(private EitaaGatewayClient $client) {}

    /**
     * @return array<string, mixed>
     */
    public function sendCode(string $phone, string $imei): array
    {
        return $this->arrayResponse($this->client->send(
            method: 'auth.sendCode',
            params: [
                'phone_number' => $phone,
                'api_id' => $this->apiId(),
                'api_hash' => $this->apiHash(),
                'settings' => [
                    '_' => 'codeSettings',
                    'flags' => 0,
                ],
            ],
            imei: $imei,
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function signIn(EitaaAccountLoginAttempt $attempt, string $code): array
    {
        return $this->arrayResponse($this->client->send(
            method: 'auth.signIn',
            params: [
                'phone_number' => $attempt->phone,
                'phone_code_hash' => $attempt->phone_code_hash,
                'phone_code' => $code,
            ],
            imei: $attempt->imei,
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function signUp(EitaaAccountLoginAttempt $attempt, string $code, string $firstName, string $lastName): array
    {
        return $this->arrayResponse($this->client->send(
            method: 'auth.signUp',
            params: [
                'phone_number' => $attempt->phone,
                'phone_code_hash' => $attempt->phone_code_hash,
                'phone_code' => $code,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'app_info' => $this->appInfo(),
            ],
            imei: $attempt->imei,
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function getContacts(EitaaAccount $account): array
    {
        return $this->sendAsAccount($account, 'contacts.getContacts', [
            'hash' => '0',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function importPhoneContact(EitaaAccount $account, string $phone, string $label): array
    {
        return $this->sendAsAccount($account, 'contacts.importContacts', [
            'contacts' => [[
                '_' => 'inputPhoneContact',
                'client_id' => (string) random_int(1, PHP_INT_MAX),
                'phone' => $phone,
                'first_name' => $label,
                'last_name' => '',
            ]],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function resolveUsername(EitaaAccount $account, string $username): array
    {
        return $this->sendAsAccount($account, 'contacts.resolveUsername', [
            'username' => ltrim($username, '@'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getDialogs(EitaaAccount $account, int $limit = 50): array
    {
        return $this->sendAsAccount($account, 'messages.getDialogs', [
            'flags' => 0,
            'offset_date' => 0,
            'offset_id' => 0,
            'offset_peer' => ['_' => 'inputPeerEmpty'],
            'limit' => $limit,
            'hash' => '0',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getHistory(EitaaAccount $account, string $peerId, ?string $accessHash, int $limit = 50): array
    {
        return $this->sendAsAccount($account, 'messages.getHistory', [
            'peer' => [
                '_' => 'inputPeerUser',
                'user_id' => $peerId,
                'access_hash' => $accessHash ?? '0',
            ],
            'offset_id' => 0,
            'offset_date' => 0,
            'add_offset' => 0,
            'limit' => $limit,
            'max_id' => 0,
            'min_id' => 0,
            'hash' => '0',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function sendMessage(EitaaAccount $account, string $peerId, ?string $accessHash, string $message): array
    {
        return $this->sendAsAccount($account, 'messages.sendMessage', [
            'flags' => 0,
            'peer' => [
                '_' => 'inputPeerUser',
                'user_id' => $peerId,
                'access_hash' => $accessHash ?? '0',
            ],
            'message' => $message,
            'random_id' => (string) random_int(1, PHP_INT_MAX),
        ]);
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function sendAsAccount(EitaaAccount $account, string $method, array $params): array
    {
        return $this->arrayResponse($this->client->send(
            method: $method,
            params: $params,
            token: $account->token,
            imei: $account->imei,
        ));
    }

    private function apiId(): int
    {
        $apiId = config('eitaa.api_id');

        if (! is_numeric($apiId)) {
            throw ValidationException::withMessages([
                'phone' => __('Eitaa API credentials are not configured.'),
            ]);
        }

        return (int) $apiId;
    }

    private function apiHash(): string
    {
        $apiHash = config('eitaa.api_hash');

        if (! is_string($apiHash) || $apiHash === '') {
            throw ValidationException::withMessages([
                'phone' => __('Eitaa API credentials are not configured.'),
            ]);
        }

        return $apiHash;
    }

    /**
     * @return array<string, mixed>
     */
    private function appInfo(): array
    {
        return [
            '_' => 'eitaaAppInfo',
            'build_version' => (int) config('eitaa.app_info.build_version', 1),
            'device_model' => (string) config('eitaa.app_info.device_model', 'Web'),
            'system_version' => (string) config('eitaa.app_info.system_version', 'Laravel'),
            'app_version' => (string) config('eitaa.app_info.app_version', '1.0.0'),
            'lang_code' => (string) config('eitaa.app_info.lang_code', 'fa'),
            'sign' => (string) config('eitaa.app_info.sign', ''),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function arrayResponse(mixed $response): array
    {
        return is_array($response) ? $response : [];
    }
}
