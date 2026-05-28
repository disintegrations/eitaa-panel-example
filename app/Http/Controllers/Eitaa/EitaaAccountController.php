<?php

namespace App\Http\Controllers\Eitaa;

use App\Http\Controllers\Controller;
use App\Models\EitaaAccount;
use App\Models\EitaaAccountLoginAttempt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EitaaAccountController extends Controller
{
    public function index(Request $request): Response
    {
        $accounts = $request->user()
            ->eitaaAccounts()
            ->withCount(['contacts', 'conversations'])
            ->latest()
            ->get()
            ->map(fn (EitaaAccount $account): array => [
                'id' => $account->id,
                'phone' => $account->phone,
                'username' => $account->username,
                'first_name' => $account->first_name,
                'last_name' => $account->last_name,
                'display_name' => $account->displayName(),
                'status' => $account->status,
                'contacts_count' => $account->contacts_count,
                'conversations_count' => $account->conversations_count,
                'contacts_synced_at' => $account->contacts_synced_at?->toISOString(),
                'dialogs_synced_at' => $account->dialogs_synced_at?->toISOString(),
                'created_at' => $account->created_at->toISOString(),
            ]);

        $loginAttempts = EitaaAccountLoginAttempt::query()
            ->whereBelongsTo($request->user())
            ->whereIn('status', ['code_sent', 'signup_required'])
            ->where('expires_at', '>', now())
            ->latest()
            ->get()
            ->map(fn (EitaaAccountLoginAttempt $attempt): array => [
                'id' => $attempt->id,
                'phone' => $attempt->phone,
                'status' => $attempt->status,
                'expires_at' => $attempt->expires_at->toISOString(),
            ]);

        return Inertia::render('eitaa/accounts/index', [
            'accounts' => $accounts,
            'loginAttempts' => $loginAttempts,
        ]);
    }

    public function destroy(EitaaAccount $eitaaAccount): RedirectResponse
    {
        $this->authorize('delete', $eitaaAccount);

        $eitaaAccount->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Eitaa account removed.')]);

        return to_route('eitaa.accounts.index');
    }
}
