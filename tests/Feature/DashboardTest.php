<?php

use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

test('guests are redirected to the login page', function () {
    get('/dashboard')->assertRedirect('/login');
});

test('dashboard shows the signed-in user', function () {
    $user = User::factory()->create(['name' => 'Ada Lovelace']);

    actingAs($user)->get('/dashboard')->assertOk()->assertSee('Ada Lovelace');
});
