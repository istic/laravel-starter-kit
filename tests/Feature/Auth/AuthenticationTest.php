<?php

use App\Models\User;

use function Pest\Laravel\assertAuthenticated;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

test('login screen renders', function () {
    get('/login')->assertOk()->assertSee('Log in');
});

test('users can authenticate with the login screen', function () {
    $user = User::factory()->create();

    post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/dashboard');

    assertAuthenticated();
});

test('users can not authenticate with an invalid password', function () {
    $user = User::factory()->create();

    post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertSessionHasErrors('email');

    assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/logout')->assertRedirect('/');

    assertGuest();
});
