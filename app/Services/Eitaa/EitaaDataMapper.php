<?php

namespace App\Services\Eitaa;

use App\EitaaMessageStatus;
use App\Models\EitaaAccount;
use App\Models\EitaaContact;
use App\Models\EitaaConversation;
use App\Models\EitaaMessage;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use JsonSerializable;
use Stringable;

class EitaaDataMapper
{
    /**
     * @param  array<string, mixed>  $user
     */
    public function upsertContact(EitaaAccount $account, array $user): ?EitaaContact
    {
        $userId = $this->stringOrNull(Arr::get($user, 'id'));

        if ($userId === null) {
            return null;
        }

        $contact = EitaaContact::withTrashed()->firstOrNew([
            'eitaa_account_id' => $account->id,
            'eitaa_user_id' => $userId,
        ]);

        $contact->fill([
            'access_hash' => $this->stringOrNull(Arr::get($user, 'access_hash')),
            'phone' => $this->stringOrNull(Arr::get($user, 'phone')),
            'username' => $this->stringOrNull(Arr::get($user, 'username')),
            'first_name' => $this->stringOrNull(Arr::get($user, 'first_name')),
            'last_name' => $this->stringOrNull(Arr::get($user, 'last_name')),
            'is_self' => (bool) Arr::get($user, 'pFlags.self', false),
            'is_contact' => (bool) Arr::get($user, 'pFlags.contact', false),
            'is_mutual_contact' => (bool) Arr::get($user, 'pFlags.mutual_contact', false),
        ]);

        $contact->save();

        if ($contact->trashed()) {
            $contact->restore();
        }

        return $contact->refresh();
    }

    /**
     * @param  array<int, array<string, mixed>>  $users
     * @return array<string, EitaaContact>
     */
    public function upsertContacts(EitaaAccount $account, array $users): array
    {
        $contacts = [];

        foreach ($users as $user) {
            $contact = $this->upsertContact($account, $user);

            if ($contact !== null) {
                $contacts[$contact->eitaa_user_id] = $contact;
            }
        }

        return $contacts;
    }

    /**
     * @param  array<string, mixed>  $user
     * @return array<string, mixed>
     */
    public function accountAttributesFromUser(array $user, string $token, string $phone, string $imei): array
    {
        return [
            'eitaa_user_id' => $this->stringOrNull(Arr::get($user, 'id')),
            'access_hash' => $this->stringOrNull(Arr::get($user, 'access_hash')),
            'phone' => $phone,
            'username' => $this->stringOrNull(Arr::get($user, 'username')),
            'first_name' => $this->stringOrNull(Arr::get($user, 'first_name')),
            'last_name' => $this->stringOrNull(Arr::get($user, 'last_name')),
            'token' => $token,
            'imei' => $imei,
            'status' => 'connected',
            'token_refreshed_at' => now(),
        ];
    }

    /**
     * @param  array<string, mixed>  $message
     */
    public function upsertMessage(EitaaConversation $conversation, array $message): ?EitaaMessage
    {
        $messageId = Arr::get($message, 'id');

        if (! is_int($messageId) || $messageId <= 0) {
            return null;
        }

        $outgoing = (bool) Arr::get($message, 'pFlags.out', false);
        $sentAt = $this->timestampOrNull(Arr::get($message, 'date'));

        return EitaaMessage::updateOrCreate(
            [
                'eitaa_conversation_id' => $conversation->id,
                'eitaa_message_id' => $messageId,
            ],
            [
                'sender_eitaa_user_id' => $this->senderIdFor($conversation, $message, $outgoing),
                'outgoing' => $outgoing,
                'body' => $this->stringOrNull(Arr::get($message, 'message')),
                'status' => EitaaMessageStatus::Sent->value(),
                'failure_reason' => null,
                'raw_payload' => $this->jsonSafePayload($message),
                'sent_at' => $sentAt,
            ],
        );
    }

    public function peerFromDialog(array $dialog): ?string
    {
        $peer = Arr::get($dialog, 'peer');

        if (! is_array($peer) || Arr::get($peer, '_') !== 'peerUser') {
            return null;
        }

        return $this->stringOrNull(Arr::get($peer, 'user_id'));
    }

    /**
     * @param  array<string, mixed>  $response
     * @return array<int, array<string, mixed>>
     */
    public function usersFromResponse(array $response): array
    {
        $users = Arr::get($response, 'users', []);

        return is_array($users) ? $users : [];
    }

    /**
     * @param  array<string, mixed>  $response
     * @return array<int, array<string, mixed>>
     */
    public function messagesFromResponse(array $response): array
    {
        $messages = Arr::get($response, 'messages', []);

        return is_array($messages) ? $messages : [];
    }

    /**
     * @param  array<string, mixed>  $response
     * @return array<int, array<string, mixed>>
     */
    public function dialogsFromResponse(array $response): array
    {
        $dialogs = Arr::get($response, 'dialogs', []);

        return is_array($dialogs) ? $dialogs : [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function jsonSafePayload(array $payload): array
    {
        $safePayload = $this->jsonSafeValue($payload);

        return is_array($safePayload) ? $safePayload : [];
    }

    private function senderIdFor(EitaaConversation $conversation, array $message, bool $outgoing): ?string
    {
        if ($outgoing) {
            return $conversation->account?->eitaa_user_id;
        }

        $fromId = Arr::get($message, 'from_id');
        if (is_array($fromId) && Arr::get($fromId, '_') === 'peerUser') {
            return $this->stringOrNull(Arr::get($fromId, 'user_id'));
        }

        $peerId = Arr::get($message, 'peer_id');
        if (is_array($peerId) && Arr::get($peerId, '_') === 'peerUser') {
            return $this->stringOrNull(Arr::get($peerId, 'user_id'));
        }

        return null;
    }

    private function timestampOrNull(mixed $timestamp): ?Carbon
    {
        if (! is_int($timestamp) || $timestamp <= 0) {
            return null;
        }

        return Carbon::createFromTimestamp($timestamp);
    }

    private function stringOrNull(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $string = (string) $value;

        if (mb_check_encoding($string, 'UTF-8')) {
            return $string;
        }

        return $this->utf8WithReplacement($string);
    }

    private function jsonSafeValue(mixed $value): mixed
    {
        if (is_array($value)) {
            $safe = [];

            foreach ($value as $key => $child) {
                $safe[$this->jsonSafeKey($key)] = $this->jsonSafeValue($child);
            }

            return $safe;
        }

        if (is_string($value)) {
            if (mb_check_encoding($value, 'UTF-8')) {
                return $value;
            }

            return [
                '_eitaa_payload_type' => 'binary',
                'encoding' => 'base64',
                'value' => base64_encode($value),
            ];
        }

        if ($value instanceof Arrayable) {
            return $this->jsonSafeValue($value->toArray());
        }

        if ($value instanceof JsonSerializable) {
            return $this->jsonSafeValue($value->jsonSerialize());
        }

        if ($value instanceof Stringable) {
            return $this->jsonSafeValue((string) $value);
        }

        return is_scalar($value) || $value === null ? $value : null;
    }

    private function jsonSafeKey(int|string $key): int|string
    {
        if (is_int($key) || mb_check_encoding($key, 'UTF-8')) {
            return $key;
        }

        return 'binary:'.base64_encode($key);
    }

    private function utf8WithReplacement(string $value): string
    {
        $encoded = json_encode($value, JSON_INVALID_UTF8_SUBSTITUTE);

        if (! is_string($encoded)) {
            return '';
        }

        $decoded = json_decode($encoded);

        return is_string($decoded) ? $decoded : '';
    }
}
