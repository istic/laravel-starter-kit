<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/version', function () {
    return response()->json(config('version'));
})->name('version');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::view('/profile', 'profile.edit')->name('profile');

    // Adding or deleting a passkey needs a recent password confirmation.
    // This GET route lets the password.confirm middleware remember where to
    // come back to, which the passkey endpoints themselves can't.
    Route::get('/profile/passkeys', fn () => redirect()->to(route('profile').'#passkeys'))
        ->middleware('password.confirm')
        ->name('profile.passkeys');
});
