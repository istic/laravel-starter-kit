<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Laravel\Passkeys\Passkey;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\getJson;

function passkeyFor(User $user, string $name = 'MacBook Touch ID'): Passkey
{
    return $user->passkeys()->create([
        'name' => $name,
        'credential_id' => bin2hex(random_bytes(16)),
        'credential' => ['aaguid' => '00000000-0000-0000-0000-000000000000'],
    ]);
}

test('passkey routes are registered', function (string $name) {
    expect(Route::has($name))->toBeTrue();
})->with([
    'passkey.login-options',
    'passkey.login',
    'passkey.registration-options',
    'passkey.store',
    'passkey.destroy',
]);

test('the relying party is the host of APP_URL', function () {
    expect(config('passkeys.relying_party_id'))
        ->toBe(parse_url(config('app.url'), PHP_URL_HOST))
        ->and(config('passkeys.allowed_origins'))
        ->toBe([config('app.url')]);
});

test('guests get passkey login options', function () {
    getJson('/passkeys/login/options')->assertOk();
});

test('adding a passkey requires password confirmation', function () {
    actingAs(User::factory()->create())
        ->get('/user/passkeys/options')
        ->assertRedirect('/user/confirm-password');
});

test('the login page offers passkey sign-in', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('data-passkey-login', false)
        ->assertSee('autocomplete="username webauthn"', false);
});

test('the profile lists the user\'s passkeys', function () {
    $user = User::factory()->create();
    passkeyFor($user, 'Work YubiKey');

    actingAs($user)
        ->get('/profile')
        ->assertOk()
        ->assertSee('Work YubiKey');
});

test('managing passkeys asks for password confirmation first', function () {
    $user = User::factory()->create();
    passkeyFor($user);

    actingAs($user)
        ->get('/profile')
        ->assertOk()
        ->assertSee(route('profile.passkeys'), false)
        ->assertDontSee('data-passkey-register', false)
        ->assertDontSee('name="_method" value="DELETE"', false);
});

test('the passkey management link confirms the password then returns to the profile', function () {
    $user = User::factory()->create();

    actingAs($user)->get(route('profile.passkeys'))->assertRedirect('/user/confirm-password');

    actingAs($user)
        ->post('/user/confirm-password', ['password' => 'password'])
        ->assertRedirect(route('profile.passkeys'));

    actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('profile.passkeys'))
        ->assertRedirect(route('profile').'#passkeys');
});

test('after confirming, the profile can add and delete passkeys', function () {
    $user = User::factory()->create();
    passkeyFor($user);

    actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get('/profile')
        ->assertOk()
        ->assertSee('data-passkey-register', false)
        ->assertSee('name="_method" value="DELETE"', false);
});

test('users can delete their own passkey', function () {
    $user = User::factory()->create();
    $passkey = passkeyFor($user);

    actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->from('/profile')
        ->delete(route('passkey.destroy', $passkey))
        ->assertRedirect('/profile');

    expect(Passkey::find($passkey->id))->toBeNull();
});

test('users cannot delete another user\'s passkey', function () {
    $passkey = passkeyFor(User::factory()->create());

    actingAs(User::factory()->create())
        ->withSession(['auth.password_confirmed_at' => time()])
        ->delete(route('passkey.destroy', $passkey))
        ->assertForbidden();

    expect(Passkey::find($passkey->id))->not->toBeNull();
});

test('removing a passkey after the confirmation expired returns to the profile once confirmed', function () {
    $user = User::factory()->create();
    $passkey = passkeyFor($user);

    // The Remove form was rendered while confirmed, but the confirmation has
    // since expired: the DELETE is sent to confirm the password first.
    actingAs($user)
        ->from('/profile')
        ->delete(route('passkey.destroy', $passkey))
        ->assertRedirect('/user/confirm-password');

    // For a non-GET request Laravel remembers the previous page, not the
    // DELETE URL, so confirming goes back to the profile rather than a 405.
    actingAs($user)
        ->post('/user/confirm-password', ['password' => 'password'])
        ->assertRedirect('/profile');

    expect(Passkey::find($passkey->id))->not->toBeNull();
});

test('passkey sign-in is rate limited per IP even when the credential id changes', function () {
    $statuses = collect(range(1, 31))->map(fn () => $this->postJson('/passkeys/login', [
        'credential' => ['id' => bin2hex(random_bytes(16))],
    ])->status());

    expect($statuses->last())->toBe(429);
});
