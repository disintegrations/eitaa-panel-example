<?php

namespace App\Services\Eitaa;

use App\EitaaMessageStatus;
use App\Models\EitaaAccount;
use App\Models\EitaaAccountLoginAttempt;
use App\Models\EitaaContact;
use App\Models\EitaaConversation;
use App\Models\EitaaMessage;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class EitaaSynchronizer
{
    public function __construct(
        private EitaaGateway $gateway,
        private EitaaDataMapper $mapper,
    ) {}

    /**
     * @param  array<string, mixed>  $authorization
     */
    public function connectAccount(User $user, EitaaAccountLoginAttempt $attempt, array $authorization): EitaaAccount
    {
        $token = Arr::get($authorization, 'token');
        $eitaaUser = Arr::get($authorization, 'user');

        if (! is_string($token) || ! is_array($eitaaUser)) {
            throw ValidationException::withMessages([
                'code' => __('Eitaa did not return account authorization data.'),
            ]);
        }

        return DB::transaction(function () use ($user, $attempt, $token, $eitaaUser): EitaaAccount {
            $account = EitaaAccount::withTrashed()->firstOrNew([
                'user_id' => $user->id,
                'phone' => $attempt->phone,
            ]);

            $account->fill($this->mapper->accountAttributesFromUser(
                user: $eitaaUser,
                token: $token,
                phone: $attempt->phone,
                imei: $attempt->imei,
            ));
            $account->save();

            if ($account->trashed()) {
                $account->restore();
            }

            $this->mapper->upsertContact($account->refresh(), $eitaaUser);

            $attempt->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            return $account->refresh();
        });
    }

    public function syncContacts(EitaaAccount $account): int
    {
        $response = $this->gateway->getContacts($account);
        $contacts = $this->mapper->upsertContacts($account, $this->mapper->usersFromResponse($response));

        $account->forceFill(['contacts_synced_at' => now()])->save();

        return count($contacts);
    }

    public function syncDialogs(EitaaAccount $account): int
    {
        $response = $this->gateway->getDialogs($account);
        $contacts = $this->mapper->upsertContacts($account, $this->mapper->usersFromResponse($response));
        $messages = collect($this->mapper->messagesFromResponse($response))->keyBy('id');
        $synced = 0;

        foreach ($this->mapper->dialogsFromResponse($response) as $dialog) {
            $peerId = $this->mapper->peerFromDialog($dialog);

            if ($peerId === null) {
                continue;
            }

            $contact = $contacts[$peerId] ?? $account->contacts()->where('eitaa_user_id', $peerId)->first();
            $topMessage = $messages->get(Arr::get($dialog, 'top_message'));

            $this->conversationForContact(
                account: $account,
                peerId: $peerId,
                contact: $contact,
                attributes: [
                    'unread_count' => (int) Arr::get($dialog, 'unread_count', 0),
                    'last_message_preview' => is_array($topMessage) ? Arr::get($topMessage, 'message') : null,
                    'last_message_at' => is_array($topMessage) && is_int(Arr::get($topMessage, 'date'))
                        ? Carbon::createFromTimestamp(Arr::get($topMessage, 'date'))
                        : null,
                ],
            );

            $synced++;
        }

        $account->forceFill(['dialogs_synced_at' => now()])->save();

        return $synced;
    }

    public function syncConversation(EitaaConversation $conversation): int
    {
        $conversation->loadMissing('account');

        $response = $this->gateway->getHistory(
            account: $conversation->account,
            peerId: $conversation->peer_id,
            accessHash: $conversation->access_hash,
        );

        $this->mapper->upsertContacts($conversation->account, $this->mapper->usersFromResponse($response));

        $synced = 0;
        foreach ($this->mapper->messagesFromResponse($response) as $message) {
            if ($this->mapper->upsertMessage($conversation, $message) !== null) {
                $synced++;
            }
        }

        $latest = $conversation->messages()->latest('sent_at')->first();
        $conversation->forceFill([
            'last_message_preview' => $latest?->body,
            'last_message_at' => $latest?->sent_at,
            'synced_at' => now(),
        ])->save();

        return $synced;
    }

    public function startByUsername(EitaaAccount $account, string $username): EitaaConversation
    {
        $response = $this->gateway->resolveUsername($account, $username);
        $contacts = $this->mapper->upsertContacts($account, $this->mapper->usersFromResponse($response));
        $peer = Arr::get($response, 'peer');

        if (! is_array($peer) || Arr::get($peer, '_') !== 'peerUser') {
            throw ValidationException::withMessages([
                'identifier' => __('Only Eitaa user accounts are supported in this panel.'),
            ]);
        }

        $peerId = (string) Arr::get($peer, 'user_id');
        $contact = $contacts[$peerId] ?? $account->contacts()->where('eitaa_user_id', $peerId)->first();

        if (! $contact instanceof EitaaContact) {
            throw ValidationException::withMessages([
                'identifier' => __('Eitaa did not return a user for that username.'),
            ]);
        }

        return $this->conversationForContact($account, $peerId, $contact);
    }

    public function startByPhone(EitaaAccount $account, string $phone, string $label): EitaaConversation
    {
        $response = $this->gateway->importPhoneContact($account, $phone, $label);
        $contacts = $this->mapper->upsertContacts($account, $this->mapper->usersFromResponse($response));
        $contact = collect($contacts)->first(fn (EitaaContact $contact): bool => $contact->phone === $phone);

        if (! $contact instanceof EitaaContact) {
            throw ValidationException::withMessages([
                'identifier' => __('No Eitaa user was found for that phone number.'),
            ]);
        }

        return $this->conversationForContact($account, $contact->eitaa_user_id, $contact);
    }

    public function sendTextMessage(EitaaConversation $conversation, string $body): EitaaMessage
    {
        $conversation->loadMissing('account');

        $message = $conversation->messages()->create([
            'sender_eitaa_user_id' => $conversation->account->eitaa_user_id,
            'outgoing' => true,
            'body' => $body,
            'status' => EitaaMessageStatus::Pending->value(),
            'sent_at' => now(),
        ]);

        try {
            $response = $this->gateway->sendMessage(
                account: $conversation->account,
                peerId: $conversation->peer_id,
                accessHash: $conversation->access_hash,
                message: $body,
            );

            $message->forceFill([
                'eitaa_message_id' => $this->sentMessageId($response),
                'status' => EitaaMessageStatus::Sent->value(),
                'raw_payload' => $this->mapper->jsonSafePayload($response),
            ])->save();

            $conversation->forceFill([
                'last_message_preview' => $body,
                'last_message_at' => $message->sent_at,
            ])->save();
        } catch (Throwable $throwable) {
            $message->forceFill([
                'status' => EitaaMessageStatus::Failed->value(),
                'failure_reason' => $throwable->getMessage(),
            ])->save();

            throw $throwable;
        }

        return $message->refresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function conversationForContact(EitaaAccount $account, string $peerId, ?EitaaContact $contact, array $attributes = []): EitaaConversation
    {
        $conversation = EitaaConversation::withTrashed()->firstOrNew([
            'eitaa_account_id' => $account->id,
            'peer_type' => 'user',
            'peer_id' => $peerId,
        ]);

        $conversation->fill([
            'eitaa_contact_id' => $contact?->id,
            'access_hash' => $contact?->access_hash,
            'title' => $contact?->displayName(),
            'username' => $contact?->username,
            ...$attributes,
        ]);
        $conversation->save();

        if ($conversation->trashed()) {
            $conversation->restore();
        }

        return $conversation->refresh();
    }

    /**
     * @param  array<string, mixed>  $response
     */
    private function sentMessageId(array $response): ?int
    {
        if (is_int(Arr::get($response, 'id'))) {
            return Arr::get($response, 'id');
        }

        $updates = Arr::get($response, 'updates', []);
        if (! is_array($updates)) {
            return null;
        }

        foreach ($updates as $update) {
            if (is_array($update) && Arr::get($update, '_') === 'updateNewMessage') {
                $id = Arr::get($update, 'message.id');

                return is_int($id) ? $id : null;
            }
        }

        return null;
    }
}
