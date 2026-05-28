# Eitaa Messages

Laravel/Inertia panel for managing multiple Eitaa accounts per application user.
Users can connect Eitaa accounts by phone number, sync contacts and conversations,
view message history, and send text messages through `disintegrations/eitaa-serializer`.

## Stack

- PHP 8.5
- Laravel 13
- Inertia Laravel 3
- React 19
- Tailwind CSS 4
- Laravel Fortify 1
- Laravel Wayfinder
- Pest 4
- SQLite by default
- Composer package: `disintegrations/eitaa-serializer`

## Setup

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan eitaa:configure --no-interaction
php artisan migrate
npm run build
```

For development:

```bash
composer run dev
```

The dev script starts Laravel, Vite, the queue listener, and Pail logs together.

## Eitaa Configuration

The Eitaa panel reads configuration from `config/eitaa.php`. The quickest local setup is:

```bash
php artisan eitaa:configure --no-interaction
```

That command writes `.env` values and fills default web-style credentials:

```dotenv
EITAA_GATEWAY_ENDPOINT=https://sajad.eitaa.ir/eitaa/
EITAA_LAYER=133
EITAA_DEFAULT_IMEI=00__web
EITAA_TIMEOUT=30
EITAA_API_ID=2496
EITAA_API_HASH=8da85b0d5bfe62527e5b244c209159c3
EITAA_LOGIN_CODE_TTL_MINUTES=10
EITAA_CONVERSATION_POLL_SECONDS=10
EITAA_APP_BUILD_VERSION=1
EITAA_APP_DEVICE_MODEL=Web
EITAA_APP_SYSTEM_VERSION=Laravel
EITAA_APP_VERSION=1.0.0
EITAA_APP_LANG_CODE=fa
EITAA_APP_SIGN=
```

Override credentials only when needed:

```bash
php artisan eitaa:configure --api-id=123 --api-hash=abc --no-interaction
```

## Eitaa Features

- Each authenticated and verified Laravel user can add multiple Eitaa accounts by phone number.
- Login flow supports code request, code verification, and signup-required completion.
- Contacts can be synced into local cache.
- Conversations can be synced from Eitaa dialogs or started by username or phone number.
- Conversation history can be refreshed.
- Users can send text messages to synced conversations.
- Policies restrict accounts and conversations to their owning Laravel user.
- Raw Eitaa payloads are stored for debugging, with binary strings converted to base64 metadata so JSON encoding does not fail.

## Eitaa Routes

All Eitaa routes are under `web`, `auth`, and `verified` middleware.

```text
GET     /eitaa/accounts
POST    /eitaa/accounts/login-code
DELETE  /eitaa/accounts/{eitaaAccount}
GET     /eitaa/accounts/{eitaaAccount}/contacts
POST    /eitaa/accounts/{eitaaAccount}/contacts/sync
GET     /eitaa/accounts/{eitaaAccount}/conversations
POST    /eitaa/accounts/{eitaaAccount}/conversations
POST    /eitaa/accounts/{eitaaAccount}/conversations/sync
GET     /eitaa/conversations/{eitaaConversation}
POST    /eitaa/conversations/{eitaaConversation}/messages
POST    /eitaa/conversations/{eitaaConversation}/sync
POST    /eitaa/login-attempts/{eitaaAccountLoginAttempt}/verify
POST    /eitaa/login-attempts/{eitaaAccountLoginAttempt}/signup
```

## Data Model

Eitaa tables:

- `eitaa_accounts`: connected Eitaa sessions for app users.
- `eitaa_account_login_attempts`: pending phone-code login attempts.
- `eitaa_contacts`: synced Eitaa users per connected account.
- `eitaa_conversations`: local conversation index per connected account.
- `eitaa_messages`: synced and locally sent messages.

Important models and services:

- `App\Models\EitaaAccount`
- `App\Models\EitaaAccountLoginAttempt`
- `App\Models\EitaaContact`
- `App\Models\EitaaConversation`
- `App\Models\EitaaMessage`
- `App\Services\Eitaa\EitaaGateway`
- `App\Services\Eitaa\EitaaDataMapper`
- `App\Services\Eitaa\EitaaSynchronizer`
- `App\Services\Eitaa\EitaaPhoneNumber`

## Frontend

Eitaa pages:

- `resources/js/pages/eitaa/accounts/index.tsx`
- `resources/js/pages/eitaa/contacts/index.tsx`
- `resources/js/pages/eitaa/conversations/index.tsx`
- `resources/js/pages/eitaa/conversations/show.tsx`

Navigation includes an "Eitaa accounts" item in the app header/sidebar.

Global text font is `IRANSansWeb`, loaded from:

```text
resources/fonts/IRANSansWeb/
```

Tailwind uses this via `--font-sans` in `resources/css/app.css`.

## Verification

Useful checks:

```bash
vendor/bin/pint --dirty --format agent
php artisan test --compact
npm run types:check
npm run build
```

Most recent verified state:

- `vendor/bin/pint --dirty --format agent` passed.
- Eitaa-focused Pest tests passed.
- Full Pest suite passed: 57 tests.
- `npm run types:check` passed.
- `npm run build` passed and emitted IRANSansWeb assets.

## Continuation Context

- The user wants Codex only. Keep `boost.json` with only `"codex"` in the `agents` array.
- Use the local skill at `.agents/skills/eitaa-serializer/SKILL.md` for Eitaa serializer work.
- The serializer sends TL payloads to `https://sajad.eitaa.ir/eitaa/`.
- TL constructor predicates use `_`, for example `['_'=> 'inputPeerUser']`.
- Large `long` values should be passed as strings.
- Authenticated Eitaa methods require the stored account `token` and `imei`.
- No-auth smoke methods are `help.getConfig` and `help.getNearestDc`.
- Do not store raw binary strings directly inside JSON-cast attributes. `EitaaDataMapper::jsonSafePayload()` exists for that.
- `php artisan eitaa:configure --no-interaction` should not ask for API credentials; it uses the web defaults above.
- If config values do not update, run `php artisan config:clear`.
- If frontend routes change, run `php artisan wayfinder:generate --with-form --no-interaction`.
- If frontend changes are not visible, run `npm run dev`, `npm run build`, or `composer run dev`.

## Known Notes

- The app currently supports user conversations through Eitaa `inputPeerUser`.
- Group/channel support is not implemented yet.
- Message sending currently supports text messages.
- Media payloads may be present in synced messages and are preserved in `raw_payload`, but the UI currently displays text bodies.
