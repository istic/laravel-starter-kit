<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\actingAs;

test('profile page is displayed', function () {
    actingAs(User::factory()->create())
        ->get('/profile')
        ->assertOk()
        ->assertSee('Profile information')
        ->assertSee('Update password');
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    actingAs($user)
        ->from('/profile')
        ->put('/user/profile-information', [
            'name' => 'New Name',
            'email' => 'new@example.com',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    expect($user->name)->toBe('New Name')
        ->and($user->email)->toBe('new@example.com')
        ->and($user->email_verified_at)->toBeNull();
});

test('password can be updated', function () {
    $user = User::factory()->create();

    actingAs($user)
        ->from('/profile')
        ->put('/user/password', [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue();
});

test('correct password must be provided to update password', function () {
    $user = User::factory()->create();

    actingAs($user)
        ->from('/profile')
        ->put('/user/password', [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertSessionHasErrorsIn('updatePassword', 'current_password')
        ->assertRedirect('/profile');
});
