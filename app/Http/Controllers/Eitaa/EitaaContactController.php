<?php

namespace App\Http\Controllers\Eitaa;

use App\Http\Controllers\Controller;
use App\Models\EitaaAccount;
use App\Models\EitaaContact;
use App\Services\Eitaa\EitaaSynchronizer;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class EitaaContactController extends Controller
{
    public function index(EitaaAccount $eitaaAccount): Response
    {
        $this->authorize('view', $eitaaAccount);

        $contacts = $eitaaAccount->contacts()
            ->latest()
            ->get()
            ->map(fn (EitaaContact $contact): array => [
                'id' => $contact->id,
                'eitaa_user_id' => $contact->eitaa_user_id,
                'phone' => $contact->phone,
                'username' => $contact->username,
                'first_name' => $contact->first_name,
                'last_name' => $contact->last_name,
                'display_name' => $contact->displayName(),
                'is_contact' => $contact->is_contact,
                'is_mutual_contact' => $contact->is_mutual_contact,
            ]);

        return Inertia::render('eitaa/contacts/index', [
            'account' => [
                'id' => $eitaaAccount->id,
                'display_name' => $eitaaAccount->displayName(),
                'phone' => $eitaaAccount->phone,
                'contacts_synced_at' => $eitaaAccount->contacts_synced_at?->toISOString(),
            ],
            'contacts' => $contacts,
        ]);
    }

    public function sync(EitaaAccount $eitaaAccount, EitaaSynchronizer $synchronizer): RedirectResponse
    {
        $this->authorize('update', $eitaaAccount);

        $count = $synchronizer->syncContacts($eitaaAccount);

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('{0} No contacts synced.|{1} One contact synced.|[2,*] :count contacts synced.', $count, ['count' => $count])]);

        return to_route('eitaa.accounts.contacts.index', $eitaaAccount);
    }
}
