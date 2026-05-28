<?php

use App\Http\Controllers\Eitaa\EitaaAccountController;
use App\Http\Controllers\Eitaa\EitaaAccountLoginController;
use App\Http\Controllers\Eitaa\EitaaContactController;
use App\Http\Controllers\Eitaa\EitaaConversationController;
use App\Http\Controllers\Eitaa\EitaaMessageController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::prefix('eitaa')->name('eitaa.')->group(function () {
        Route::get('accounts', [EitaaAccountController::class, 'index'])->name('accounts.index');
        Route::delete('accounts/{eitaaAccount}', [EitaaAccountController::class, 'destroy'])->name('accounts.destroy');

        Route::post('accounts/login-code', [EitaaAccountLoginController::class, 'store'])->name('accounts.login-code.store');
        Route::post('login-attempts/{eitaaAccountLoginAttempt}/verify', [EitaaAccountLoginController::class, 'verify'])->name('login-attempts.verify');
        Route::post('login-attempts/{eitaaAccountLoginAttempt}/signup', [EitaaAccountLoginController::class, 'signup'])->name('login-attempts.signup');

        Route::get('accounts/{eitaaAccount}/contacts', [EitaaContactController::class, 'index'])->name('accounts.contacts.index');
        Route::post('accounts/{eitaaAccount}/contacts/sync', [EitaaContactController::class, 'sync'])->name('accounts.contacts.sync');

        Route::get('accounts/{eitaaAccount}/conversations', [EitaaConversationController::class, 'index'])->name('accounts.conversations.index');
        Route::post('accounts/{eitaaAccount}/conversations', [EitaaConversationController::class, 'store'])->name('accounts.conversations.store');
        Route::post('accounts/{eitaaAccount}/conversations/sync', [EitaaConversationController::class, 'syncDialogs'])->name('accounts.conversations.sync');

        Route::get('conversations/{eitaaConversation}', [EitaaConversationController::class, 'show'])->name('conversations.show');
        Route::post('conversations/{eitaaConversation}/sync', [EitaaConversationController::class, 'sync'])->name('conversations.sync');
        Route::post('conversations/{eitaaConversation}/messages', [EitaaMessageController::class, 'store'])->name('conversations.messages.store');
    });
});

require __DIR__.'/settings.php';
