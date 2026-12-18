<?php

use function Pest\Laravel\get;

it('renders the welcome page with Bootstrap and no Tailwind classes', function () {
    get('/')
        ->assertOk()
        ->assertSee('name="csrf-token"', false)
        ->assertSee('data-bs-theme', false)
        ->assertDontSee('lg:max-w-4xl', false)
        ->assertDontSee('--tw-', false);
});

it('links to login and register for guests', function () {
    get('/')
        ->assertOk()
        ->assertSee(route('login'), false)
        ->assertSee(route('register'), false);
})->todo();
