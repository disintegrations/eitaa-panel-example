<?php

namespace App\Http\Controllers\Eitaa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Eitaa\SendEitaaMessageRequest;
use App\Models\EitaaConversation;
use App\Services\Eitaa\EitaaSynchronizer;
use Illuminate\Http\RedirectResponse;

class EitaaMessageController extends Controller
{
    public function store(
        SendEitaaMessageRequest $request,
        EitaaConversation $eitaaConversation,
        EitaaSynchronizer $synchronizer,
    ): RedirectResponse {
        $synchronizer->sendTextMessage($eitaaConversation, $request->validated('message'));

        return to_route('eitaa.conversations.show', $eitaaConversation);
    }
}
