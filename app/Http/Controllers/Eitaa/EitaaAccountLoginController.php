<?php

namespace App\Http\Controllers\Eitaa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Eitaa\CompleteEitaaAccountSignupRequest;
use App\Http\Requests\Eitaa\RequestEitaaAccountCodeRequest;
use App\Http\Requests\Eitaa\VerifyEitaaAccountCodeRequest;
use App\Models\EitaaAccountLoginAttempt;
use App\Services\Eitaa\EitaaGateway;
use App\Services\Eitaa\EitaaPhoneNumber;
use App\Services\Eitaa\EitaaSynchronizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use InvalidArgumentException;

class EitaaAccountLoginController extends Controller
{
    public function store(
        RequestEitaaAccountCodeRequest $request,
        EitaaPhoneNumber $phoneNumber,
        EitaaGateway $gateway,
    ): RedirectResponse {
        try {
            $phone = $phoneNumber->normalize($request->validated('phone'));
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['phone' => $exception->getMessage()]);
        }

        $imei = $phoneNumber->imeiFor($phone);
        $response = $gateway->sendCode($phone, $imei);
        $phoneCodeHash = Arr::get($response, 'phone_code_hash');

        if (! is_string($phoneCodeHash) || $phoneCodeHash === '') {
            throw ValidationException::withMessages([
                'phone' => __('Eitaa did not return a login code hash.'),
            ]);
        }

        EitaaAccountLoginAttempt::create([
            'user_id' => $request->user()->id,
            'phone' => $phone,
            'phone_code_hash' => $phoneCodeHash,
            'imei' => $imei,
            'status' => 'code_sent',
            'expires_at' => now()->addMinutes((int) config('eitaa.login_code_ttl_minutes', 10)),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Eitaa login code requested.')]);

        return to_route('eitaa.accounts.index');
    }

    public function verify(
        VerifyEitaaAccountCodeRequest $request,
        EitaaAccountLoginAttempt $eitaaAccountLoginAttempt,
        EitaaGateway $gateway,
        EitaaSynchronizer $synchronizer,
    ): RedirectResponse {
        $this->ensureAttemptIsUsable($eitaaAccountLoginAttempt, 'code');

        $response = $gateway->signIn($eitaaAccountLoginAttempt, $request->validated('code'));

        if (Arr::get($response, '_') === 'auth.authorizationSignUpRequired') {
            $eitaaAccountLoginAttempt->update(['status' => 'signup_required']);

            Inertia::flash('toast', ['type' => 'info', 'message' => __('This phone number needs Eitaa signup details.')]);

            return to_route('eitaa.accounts.index');
        }

        $synchronizer->connectAccount($request->user(), $eitaaAccountLoginAttempt, $response);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Eitaa account connected.')]);

        return to_route('eitaa.accounts.index');
    }

    public function signup(
        CompleteEitaaAccountSignupRequest $request,
        EitaaAccountLoginAttempt $eitaaAccountLoginAttempt,
        EitaaGateway $gateway,
        EitaaSynchronizer $synchronizer,
    ): RedirectResponse {
        $this->ensureAttemptIsUsable($eitaaAccountLoginAttempt, 'code');

        $validated = $request->validated();
        $response = $gateway->signUp(
            attempt: $eitaaAccountLoginAttempt,
            code: $validated['code'],
            firstName: $validated['first_name'],
            lastName: $validated['last_name'] ?? '',
        );

        $synchronizer->connectAccount($request->user(), $eitaaAccountLoginAttempt, $response);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Eitaa account signed up and connected.')]);

        return to_route('eitaa.accounts.index');
    }

    private function ensureAttemptIsUsable(EitaaAccountLoginAttempt $attempt, string $field): void
    {
        if ($attempt->hasExpired()) {
            $attempt->update(['status' => 'expired']);

            throw ValidationException::withMessages([
                $field => __('The Eitaa login code has expired. Request a new code.'),
            ]);
        }

        if ($attempt->status === 'completed') {
            throw ValidationException::withMessages([
                $field => __('This Eitaa login attempt has already been completed.'),
            ]);
        }
    }
}
