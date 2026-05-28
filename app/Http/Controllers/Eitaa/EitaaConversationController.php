<?php

namespace App\Http\Controllers\Eitaa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Eitaa\StartEitaaConversationRequest;
use App\Models\EitaaAccount;
use App\Models\EitaaConversation;
use App\Models\EitaaMessage;
use App\Services\Eitaa\EitaaPhoneNumber;
use App\Services\Eitaa\EitaaSynchronizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class EitaaConversationController extends Controller
{
    public function index(EitaaAccount $eitaaAccount): Response
    {
        $this->authorize('view', $eitaaAccount);

        $conversations = $eitaaAccount->conversations()
            ->with('contact')
            ->latest('last_message_at')
            ->latest()
            ->get()
            ->map(fn (EitaaConversation $conversation): array => $this->conversationPayload($conversation));

        return Inertia::render('eitaa/conversations/index', [
            'account' => [
                'id' => $eitaaAccount->id,
                'display_name' => $eitaaAccount->displayName(),
                'phone' => $eitaaAccount->phone,
                'dialogs_synced_at' => $eitaaAccount->dialogs_synced_at?->toISOString(),
            ],
            'conversations' => $conversations,
        ]);
    }

    public function store(
        StartEitaaConversationRequest $request,
        EitaaAccount $eitaaAccount,
        EitaaPhoneNumber $phoneNumber,
        EitaaSynchronizer $synchronizer,
    ): RedirectResponse {
        $validated = $request->validated();

        if ($validated['mode'] === 'phone') {
            try {
                $identifier = $phoneNumber->normalize($validated['identifier']);
            } catch (InvalidArgumentException $exception) {
                throw ValidationException::withMessages(['identifier' => $exception->getMessage()]);
            }

            $conversation = $synchronizer->startByPhone($eitaaAccount, $identifier, __('Eitaa contact'));
        } else {
            $conversation = $synchronizer->startByUsername($eitaaAccount, $validated['identifier']);
        }

        return to_route('eitaa.conversations.show', $conversation);
    }

    public function show(EitaaConversation $eitaaConversation): Response
    {
        $this->authorize('view', $eitaaConversation);

        $eitaaConversation->loadMissing(['account', 'contact']);

        $messages = $eitaaConversation->messages()
            ->oldest('sent_at')
            ->oldest()
            ->get()
            ->map(fn (EitaaMessage $message): array => [
                'id' => $message->id,
                'eitaa_message_id' => $message->eitaa_message_id,
                'outgoing' => $message->outgoing,
                'body' => $message->body,
                'status' => $message->status,
                'failure_reason' => $message->failure_reason,
                'sent_at' => $message->sent_at?->toISOString(),
            ]);

        return Inertia::render('eitaa/conversations/show', [
            'account' => [
                'id' => $eitaaConversation->account->id,
                'display_name' => $eitaaConversation->account->displayName(),
                'phone' => $eitaaConversation->account->phone,
            ],
            'conversation' => $this->conversationPayload($eitaaConversation),
            'messages' => $messages,
            'pollSeconds' => (int) config('eitaa.conversation_poll_seconds', 10),
        ]);
    }

    public function sync(EitaaConversation $eitaaConversation, EitaaSynchronizer $synchronizer): RedirectResponse
    {
        $this->authorize('update', $eitaaConversation);

        $count = $synchronizer->syncConversation($eitaaConversation);

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('{0} No messages synced.|{1} One message synced.|[2,*] :count messages synced.', $count, ['count' => $count])]);

        return to_route('eitaa.conversations.show', $eitaaConversation);
    }

    public function syncDialogs(EitaaAccount $eitaaAccount, EitaaSynchronizer $synchronizer): RedirectResponse
    {
        $this->authorize('update', $eitaaAccount);

        $count = $synchronizer->syncDialogs($eitaaAccount);

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('{0} No conversations synced.|{1} One conversation synced.|[2,*] :count conversations synced.', $count, ['count' => $count])]);

        return to_route('eitaa.accounts.conversations.index', $eitaaAccount);
    }

    /**
     * @return array<string, mixed>
     */
    private function conversationPayload(EitaaConversation $conversation): array
    {
        return [
            'id' => $conversation->id,
            'peer_id' => $conversation->peer_id,
            'title' => $conversation->displayTitle(),
            'username' => $conversation->username,
            'unread_count' => $conversation->unread_count,
            'last_message_preview' => $conversation->last_message_preview,
            'last_message_at' => $conversation->last_message_at?->toISOString(),
            'synced_at' => $conversation->synced_at?->toISOString(),
        ];
    }
}
