<?php

use App\Models\EitaaAccount;
use App\Models\EitaaAccountLoginAttempt;
use App\Models\EitaaConversation;
use App\Models\EitaaMessage;
use App\Models\User;
use App\Services\Eitaa\EitaaGateway;
use Mockery\MockInterface;

beforeEach(function (): void {
    $this->withoutVite();
});

test('guests are redirected from the eitaa account panel', function (): void {
    $this->get(route('eitaa.accounts.index'))
        ->assertRedirect(route('login'));
});

test('users can view their eitaa account panel', function (): void {
    $user = User::factory()->create();
    EitaaAccount::factory()->for($user)->create(['phone' => '989121234567']);

    $this->actingAs($user)
        ->get(route('eitaa.accounts.index'))
        ->assertOk();
});

test('users can request an eitaa login code', function (): void {
    $user = User::factory()->create();

    $this->mock(EitaaGateway::class, function (MockInterface $mock): void {
        $mock->shouldReceive('sendCode')
            ->once()
            ->with('989123456789', '989123456789__web')
            ->andReturn(['_' => 'auth.sentCode', 'phone_code_hash' => 'hash-123']);
    });

    $this->actingAs($user)
        ->post(route('eitaa.accounts.login-code.store'), ['phone' => '09123456789'])
        ->assertRedirect(route('eitaa.accounts.index'));

    $this->assertDatabaseHas('eitaa_account_login_attempts', [
        'user_id' => $user->id,
        'phone' => '989123456789',
        'status' => 'code_sent',
    ]);
});

test('users can verify a code and connect an existing eitaa account', function (): void {
    $user = User::factory()->create();
    $attempt = EitaaAccountLoginAttempt::factory()->for($user)->create([
        'phone' => '989121234567',
        'phone_code_hash' => 'hash-123',
        'imei' => '989121234567__web',
    ]);

    $this->mock(EitaaGateway::class, function (MockInterface $mock) use ($attempt): void {
        $mock->shouldReceive('signIn')
            ->once()
            ->withArgs(fn (EitaaAccountLoginAttempt $givenAttempt, string $code): bool => $givenAttempt->is($attempt) && $code === '11111')
            ->andReturn([
                '_' => 'auth.authorization',
                'token' => 'token-123',
                'user' => [
                    '_' => 'user',
                    'id' => '7001',
                    'access_hash' => '9001',
                    'first_name' => 'Ali',
                    'last_name' => 'Ahmadi',
                    'phone' => '989121234567',
                ],
            ]);
    });

    $this->actingAs($user)
        ->post(route('eitaa.login-attempts.verify', $attempt), ['code' => '11111'])
        ->assertRedirect(route('eitaa.accounts.index'));

    $this->assertDatabaseHas('eitaa_accounts', [
        'user_id' => $user->id,
        'eitaa_user_id' => '7001',
        'phone' => '989121234567',
        'first_name' => 'Ali',
    ]);

    expect($attempt->refresh()->status)->toBe('completed');
});

test('signup-required verification can complete eitaa signup', function (): void {
    $user = User::factory()->create();
    $attempt = EitaaAccountLoginAttempt::factory()->for($user)->create([
        'phone' => '989121234567',
        'phone_code_hash' => 'hash-123',
        'imei' => '989121234567__web',
    ]);

    $this->mock(EitaaGateway::class, function (MockInterface $mock) use ($attempt): void {
        $mock->shouldReceive('signIn')
            ->once()
            ->andReturn(['_' => 'auth.authorizationSignUpRequired']);

        $mock->shouldReceive('signUp')
            ->once()
            ->withArgs(fn (EitaaAccountLoginAttempt $givenAttempt, string $code, string $firstName, string $lastName): bool => $givenAttempt->is($attempt)
                && $code === '11111'
                && $firstName === 'Sara'
                && $lastName === 'Karimi')
            ->andReturn([
                '_' => 'auth.authorization',
                'token' => 'token-456',
                'user' => [
                    '_' => 'user',
                    'id' => '7002',
                    'access_hash' => '9002',
                    'first_name' => 'Sara',
                    'last_name' => 'Karimi',
                    'phone' => '989121234567',
                ],
            ]);
    });

    $this->actingAs($user)
        ->post(route('eitaa.login-attempts.verify', $attempt), ['code' => '11111'])
        ->assertRedirect(route('eitaa.accounts.index'));

    expect($attempt->refresh()->status)->toBe('signup_required');

    $this->actingAs($user)
        ->post(route('eitaa.login-attempts.signup', $attempt), [
            'code' => '11111',
            'first_name' => 'Sara',
            'last_name' => 'Karimi',
        ])
        ->assertRedirect(route('eitaa.accounts.index'));

    $this->assertDatabaseHas('eitaa_accounts', [
        'user_id' => $user->id,
        'eitaa_user_id' => '7002',
        'first_name' => 'Sara',
    ]);
});

test('users cannot view contacts for another users eitaa account', function (): void {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $account = EitaaAccount::factory()->for($owner)->create();

    $this->actingAs($other)
        ->get(route('eitaa.accounts.contacts.index', $account))
        ->assertForbidden();
});

test('users can sync contacts into the local cache', function (): void {
    $user = User::factory()->create();
    $account = EitaaAccount::factory()->for($user)->create();

    $this->mock(EitaaGateway::class, function (MockInterface $mock): void {
        $mock->shouldReceive('getContacts')
            ->once()
            ->andReturn([
                '_' => 'contacts.contacts',
                'users' => [[
                    '_' => 'user',
                    'id' => '8001',
                    'access_hash' => '9901',
                    'first_name' => 'Reza',
                    'phone' => '989111111111',
                    'pFlags' => ['contact' => true],
                ]],
            ]);
    });

    $this->actingAs($user)
        ->post(route('eitaa.accounts.contacts.sync', $account))
        ->assertRedirect(route('eitaa.accounts.contacts.index', $account));

    $this->assertDatabaseHas('eitaa_contacts', [
        'eitaa_account_id' => $account->id,
        'eitaa_user_id' => '8001',
        'first_name' => 'Reza',
    ]);
});

test('users can start a conversation by username', function (): void {
    $user = User::factory()->create();
    $account = EitaaAccount::factory()->for($user)->create();

    $this->mock(EitaaGateway::class, function (MockInterface $mock): void {
        $mock->shouldReceive('resolveUsername')
            ->once()
            ->withArgs(fn (EitaaAccount $account, string $username): bool => $username === '@reza')
            ->andReturn([
                '_' => 'contacts.resolvedPeer',
                'peer' => ['_' => 'peerUser', 'user_id' => '8001'],
                'users' => [[
                    '_' => 'user',
                    'id' => '8001',
                    'access_hash' => '9901',
                    'first_name' => 'Reza',
                    'username' => 'reza',
                ]],
            ]);
    });

    $this->actingAs($user)
        ->post(route('eitaa.accounts.conversations.store', $account), [
            'mode' => 'username',
            'identifier' => '@reza',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('eitaa_conversations', [
        'eitaa_account_id' => $account->id,
        'peer_type' => 'user',
        'peer_id' => '8001',
        'username' => 'reza',
    ]);
});

test('users can send a text message', function (): void {
    $user = User::factory()->create();
    $account = EitaaAccount::factory()->for($user)->create(['eitaa_user_id' => '7001']);
    $conversation = EitaaConversation::factory()->for($account, 'account')->create([
        'peer_id' => '8001',
        'access_hash' => '9901',
    ]);

    $this->mock(EitaaGateway::class, function (MockInterface $mock): void {
        $mock->shouldReceive('sendMessage')
            ->once()
            ->withArgs(fn (EitaaAccount $account, string $peerId, ?string $accessHash, string $message): bool => $peerId === '8001'
                && $accessHash === '9901'
                && $message === 'Hello')
            ->andReturn(['_' => 'updateShortSentMessage', 'id' => 123, 'date' => now()->timestamp]);
    });

    $this->actingAs($user)
        ->post(route('eitaa.conversations.messages.store', $conversation), ['message' => 'Hello'])
        ->assertRedirect(route('eitaa.conversations.show', $conversation));

    $this->assertDatabaseHas('eitaa_messages', [
        'eitaa_conversation_id' => $conversation->id,
        'eitaa_message_id' => 123,
        'body' => 'Hello',
        'status' => 'sent',
    ]);
});

test('users can sync messages with binary values in the raw eitaa payload', function (): void {
    $user = User::factory()->create();
    $account = EitaaAccount::factory()->for($user)->create(['eitaa_user_id' => '7001']);
    $conversation = EitaaConversation::factory()->for($account, 'account')->create([
        'peer_id' => '8001',
        'access_hash' => '9901',
    ]);

    $this->mock(EitaaGateway::class, function (MockInterface $mock): void {
        $mock->shouldReceive('getHistory')
            ->once()
            ->andReturn([
                '_' => 'messages.messages',
                'users' => [],
                'messages' => [[
                    '_' => 'message',
                    'id' => 777,
                    'pFlags' => [],
                    'from_id' => ['_' => 'peerUser', 'user_id' => '8001'],
                    'peer_id' => ['_' => 'peerUser', 'user_id' => '8001'],
                    'date' => now()->timestamp,
                    'message' => 'Has binary media',
                    'media' => [
                        '_' => 'messageMediaDocument',
                        'bytes' => "\xB1\x31",
                    ],
                ]],
            ]);
    });

    $this->actingAs($user)
        ->post(route('eitaa.conversations.sync', $conversation))
        ->assertRedirect(route('eitaa.conversations.show', $conversation));

    $message = EitaaMessage::where('eitaa_conversation_id', $conversation->id)
        ->where('eitaa_message_id', 777)
        ->firstOrFail();

    expect($message->body)->toBe('Has binary media')
        ->and($message->raw_payload['media']['bytes'])->toBe([
            '_eitaa_payload_type' => 'binary',
            'encoding' => 'base64',
            'value' => base64_encode("\xB1\x31"),
        ]);
});
