<?php

use App\Models\User;

use function Pest\Laravel\actingAs;

test('confirm password screen renders', function () {
    actingAs(User::factory()->create())
        ->get('/user/confirm-password')
        ->assertOk();
});

test('password can be confirmed', function () {
    actingAs(User::factory()->create())
        ->post('/user/confirm-password', ['password' => 'password'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();
});

test('password is not confirmed with invalid password', function () {
    actingAs(User::factory()->create())
        ->post('/user/confirm-password', ['password' => 'wrong-password'])
        ->assertSessionHasErrors();
});
