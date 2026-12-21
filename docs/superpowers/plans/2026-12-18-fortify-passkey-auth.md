# Fortify + Passkeys Auth Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Make Laravel Fortify, with passkeys switched on, the kit's default sign-in, with plain Blade + Bootstrap pages, and replace Tailwind with Bootstrap kit-wide.

**Architecture:** Fortify (`laravel/fortify` ^1.45) owns every auth route and controller. The kit supplies only Fortify's published actions, a `FortifyServiceProvider` that points Fortify at our Blade views, the views themselves, and two routes of its own (`dashboard`, `profile`). Passkeys come from Fortify's `Features::passkeys()` (built on `laravel/passkeys` ^0.3). The browser side uses `@laravel/passkeys`, wired up in one small module, `resources/js/passkeys.js`.

**Tech Stack:** Laravel 13, PHP 8.4 (CI) / 8.5 (prod), Fortify 1.45, laravel/passkeys 0.3, @laravel/passkeys, Bootstrap 5.3, Vite 8, Pest 4, Larastan level 4, Pint, Biome.

**Spec:** `docs/superpowers/specs/2026-12-18-fortify-passkey-auth-design.md`

**Running checks:** PHP packages can't be installed in the main session's container. Run every `composer …` / `php artisan …` / `npm …` check in the stream-delta session (`session_01VRZvsRLRmeSFQDLm8e2Bya`, environment `stream-delta`): push the branch, then ask that session to `git pull` and run the command. It installs with `--ignore-platform-req=ext-opentelemetry`.

## Global Constraints

- Passwords stay. Passkeys are an extra way in; recovery is the ordinary password reset.
- Fortify features on: `registration`, `resetPasswords`, `emailVerification`, `updateProfileInformation`, `updatePasswords`, `passkeys(['confirmPassword' => true])`. `twoFactorAuthentication` stays **commented out**.
- Blade only — no Inertia, React, Vue, Livewire or Alpine. Bootstrap's own JS (`bootstrap/dist/js/bootstrap.bundle`) for the navbar dropdown.
- Bootstrap's precompiled CSS imported via Vite; no Sass. Dark mode follows the OS via `data-bs-theme`.
- `tailwindcss` and `@tailwindcss/vite` removed from `package.json` and `vite.config.js`; no Tailwind classes left in `resources/views`.
- Existing `/version`, `/up`, Matomo partial (`@include('partials.matomo')`) and OTEL browser init in `resources/js/app.js` keep working on every page layout.
- Passkey relying party / origins derive from `APP_URL` (Fortify's defaults); `PASSKEYS_USER_HANDLE_SECRET` documented in `.env.example`.
- `composer lint:check`, `composer stan`, `composer test`, `npx biome ci resources/` all pass at the end of every task.

## Review Focus

1. **`APP_URL` doesn't match the browser's origin** (tunnel hostname, `localhost` vs `127.0.0.1`, prod behind a proxy): passkey ceremonies fail with an opaque browser error. Expect: README states the rule and the login page shows the server's error message rather than nothing. Test in Task 4 asserts `config('passkeys.relying_party_id')` equals `APP_URL`'s host.
2. **Browser without WebAuthn support:** the passkey button must hide (not throw), and password login must still work. Covered by the `isSupported` guard in Task 4's JS, checked manually.
3. **Deleting someone else's passkey** by ID: expect 403. Test in Task 4.
4. **Adding a passkey without recent password confirmation:** expect redirect to `/user/confirm-password`. Test in Task 4.
5. **Unverified user reaching `/dashboard` or `/profile`:** expect redirect to `/email/verify`. Test in Task 2.

---

### Task 1: Bootstrap replaces Tailwind

**Files:**
- Modify: `package.json`, `package-lock.json`, `vite.config.js`, `resources/css/app.css`, `resources/js/app.js`, `resources/views/welcome.blade.php`
- Create: `resources/views/layouts/app.blade.php`, `resources/views/layouts/guest.blade.php`, `resources/views/layouts/partials/head.blade.php`
- Test: `tests/Feature/WelcomePageTest.php`

**Interfaces:**
- Produces: `<x-…>`-free layouts used with `@extends('layouts.guest')` / `@extends('layouts.app')` and `@section('title')`, `@section('content')`. `layouts.partials.head` contains `<meta name="csrf-token">`, the Matomo include, `@vite(['resources/css/app.css', 'resources/js/app.js'])`, and the inline theme script. `layouts.app` renders a navbar with the user's name dropdown (Profile link, Log out POST form to `route('logout')`) when `auth()->check()`.

- [ ] **Step 1: Write failing test** `it('renders the welcome page with Bootstrap and no Tailwind classes')`: `get('/')->assertOk()->assertSee('name="csrf-token"', false)->assertSee('data-bs-theme', false)->assertDontSee('lg:max-w-4xl', false)`. Plus `it('links to login and register for guests')` (`assertSee(route('login'))`, `assertSee(route('register'))`) — mark that one `->todo()` until Task 2 registers the routes, then un-todo it in Task 2.
- [ ] **Step 2: Run** `composer test -- --filter=WelcomePage` → FAIL on `data-bs-theme`.
- [ ] **Step 3: Swap packages:** `npm uninstall tailwindcss @tailwindcss/vite && npm install bootstrap@^5.3.9`. Remove the Tailwind import and plugin from `vite.config.js`. `resources/css/app.css` becomes `@import 'bootstrap/dist/css/bootstrap.min.css';` plus any small kit styles. `resources/js/app.js` gains `import 'bootstrap/dist/js/bootstrap.bundle.min.js';` (keep the OTEL init first). Theme script (inline in the head partial, before CSS paints): set `document.documentElement.dataset.bsTheme` from `matchMedia('(prefers-color-scheme: dark)')` and update on change.
- [ ] **Step 4: Write the layouts and rewrite `welcome.blade.php`** on `layouts.guest`: app name, one-line blurb, Log in / Register buttons when those routes exist (`Route::has('login')`), Dashboard button when signed in. Keep the Instrument Sans font via the existing `laravel-vite-plugin` bunny fonts and set Bootstrap's `--bs-body-font-family` to it.
- [ ] **Step 5: Run** `composer test`, `npm run build`, `npx biome ci resources/` → all pass; `grep -rnE 'class="[^"]*(lg:|dark:|px-[0-9])' resources/views` → no output.
- [ ] **Step 6: Commit** `git commit -m "Replace Tailwind with Bootstrap 5.3"` (the changed files only).

### Task 2: Fortify sign-in pages

**Files:**
- Modify: `composer.json`, `composer.lock`, `bootstrap/providers.php`, `app/Models/User.php`, `routes/web.php`, `.env.example`
- Create (via `php artisan fortify:install`, then edited): `config/fortify.php`, `app/Providers/FortifyServiceProvider.php`, `app/Actions/Fortify/{CreateNewUser,PasswordValidationRules,ResetUserPassword,UpdateUserPassword,UpdateUserProfileInformation}.php`, Fortify's published migration(s)
- Create: `resources/views/auth/{login,register,forgot-password,reset-password,verify-email,confirm-password}.blade.php`, `resources/views/dashboard.blade.php`
- Test: `tests/Feature/Auth/{AuthenticationTest,RegistrationTest,PasswordResetTest,EmailVerificationTest,PasswordConfirmationTest}.php`, `tests/Feature/DashboardTest.php`

**Interfaces:**
- Consumes: `layouts.guest`, `layouts.app` (Task 1).
- Produces: named routes `login`, `logout`, `register`, `password.request`, `password.reset`, `password.email`, `password.update`, `verification.notice`, `verification.verify`, `verification.send`, `password.confirm`, `dashboard` (GET `/dashboard`, middleware `auth`, `verified`). `config('fortify.home') === '/dashboard'`. `App\Models\User implements MustVerifyEmail`.

- [ ] **Step 1: Install:** `composer require laravel/fortify:^1.45` then `php artisan fortify:install`. Delete the published two-factor-columns migration (2FA is off). In `config/fortify.php` set `home` to `'/dashboard'` and the features list per Global Constraints *except* `passkeys` (Task 4 adds it). In `FortifyServiceProvider::boot()` register `Fortify::loginView('auth.login')` and the other five views; keep the stub's rate limiters.
- [ ] **Step 2: Write failing tests** (Pest ports of Laravel's starter-kit auth tests), at minimum:
  - `login screen renders` → `get('/login')->assertOk()`
  - `users can authenticate with the login screen` → post email+`password`, `assertAuthenticated()`, `assertRedirect('/dashboard')`
  - `users can not authenticate with an invalid password` → `assertGuest()`
  - `users can logout` → `post('/logout')`, `assertGuest()`, `assertRedirect('/')`
  - `new users can register` → `assertAuthenticated()`, `assertRedirect('/dashboard')`
  - `reset password link can be requested` / `password can be reset with valid token` (`Notification::fake()`, `ResetPassword`)
  - `email can be verified` (signed URL, `Event::fake()` asserts `Verified`), `email is not verified with invalid hash`
  - `unverified users are redirected from the dashboard` → `assertRedirect('/email/verify')` *(Review Focus 5)*
  - `password can be confirmed` / `password is not confirmed with invalid password`
  - `dashboard shows the user's name` for a verified user
  - un-todo the welcome-page login/register links test from Task 1.
- [ ] **Step 3: Run** `composer test` → new tests FAIL (views missing).
- [ ] **Step 4: Write the six auth views** on `layouts.guest`: Bootstrap card forms, `@csrf`, `@error`-driven `is-invalid` + `invalid-feedback`, `session('status')` alerts, "Remember me" on login, links between login/register/forgot. `dashboard.blade.php` on `layouts.app`. Add `Route::view('/dashboard', 'dashboard')->middleware(['auth', 'verified'])->name('dashboard')`. Add `implements MustVerifyEmail` to `User`. `.env.example`: `MAIL_MAILER=log` already fine; no change unless Fortify needs one.
- [ ] **Step 5: Run** all four checks → pass.
- [ ] **Step 6: Commit** `"Add Fortify sign-in with Blade + Bootstrap pages"`.

### Task 3: Profile page (details + password)

**Files:**
- Modify: `routes/web.php`, `resources/views/layouts/app.blade.php` (nav link)
- Create: `resources/views/profile/edit.blade.php`, `resources/views/profile/partials/{update-profile-information,update-password}.blade.php`
- Test: `tests/Feature/ProfileTest.php`

**Interfaces:**
- Consumes: Fortify's `user-profile-information.update` (PUT `/user/profile-information`, error bag `updateProfileInformation`, status `profile-information-updated`) and `user-password.update` (PUT `/user/password`, error bag `updatePassword`, status `password-updated`).
- Produces: route `profile` (GET `/profile`, `auth` + `verified`), view `profile.edit` with `@yield`-free sections in this order: details, password, then a `@includeWhen(Features::enabled(Features::passkeys()), 'profile.partials.passkeys')` slot Task 4 fills.

- [ ] **Step 1: Write failing tests:** `profile page is displayed`; `profile information can be updated` (name + email change, assert `email_verified_at` is null after email change); `password can be updated`; `correct password must be provided to update password` (`assertSessionHasErrorsIn('updatePassword', 'current_password')`).
- [ ] **Step 2: Run** → FAIL (no `/profile`).
- [ ] **Step 3: Implement** the route (`Route::view('/profile', 'profile.edit')`) and the two partials as Bootstrap cards posting with `@method('PUT')` to the Fortify routes, showing errors from their named bags and the status flash.
- [ ] **Step 4: Run** all checks → pass.
- [ ] **Step 5: Commit** `"Add profile page for details and password"`.

### Task 4: Passkeys

**Files:**
- Modify: `config/fortify.php`, `app/Models/User.php`, `package.json`, `package-lock.json`, `resources/js/app.js`, `resources/views/auth/login.blade.php`, `.env.example`
- Create: `resources/js/passkeys.js`, `resources/views/profile/partials/passkeys.blade.php`, the published passkeys migration (`php artisan vendor:publish --tag=fortify-migrations`, keep only the passkeys table)
- Test: `tests/Feature/Auth/PasskeyTest.php`

**Interfaces:**
- Consumes: Fortify passkey routes — `passkey.login-options` (GET `/passkeys/login/options`, guest), `passkey.login` (POST `/passkeys/login`), `passkey.registration-options` (GET `/user/passkeys/options`, auth + `password.confirm`), `passkey.store` (POST `/user/passkeys`), `passkey.destroy` (DELETE `/user/passkeys/{passkey}`; non-JSON → `back()` with status `passkey-deleted`). `@laravel/passkeys` `Passkeys.verify({ remember })`, `Passkeys.autofill()`, `Passkeys.register({ name })`, `Passkeys.isSupported()` (check exact name in the package's `src/passkeys.ts`), all reading the CSRF token from the `csrf-token` meta tag.
- Produces: `User implements Laravel\Fortify\Contracts\PasskeyUser` using `Laravel\Fortify\PasskeyAuthenticatable`. DOM hooks: `[data-passkey-login]` button, `[data-passkey-register]` form (input `name`), `[data-passkey-error]` element per form.

- [ ] **Step 1: Write failing tests:**
  - `passkey routes are registered` → `Route::has()` true for the five names above
  - `relying party matches APP_URL` → `config(['app.url' => 'https://app.example.test'])`, re-resolve, `expect(config('passkeys.relying_party_id'))->toBe('app.example.test')` *(Review Focus 1; if config is computed at boot, assert on Fortify's config default expression instead)*
  - `guests get passkey login options` → `getJson('/passkeys/login/options')->assertOk()`
  - `adding a passkey requires password confirmation` → verified user, `get('/user/passkeys/options')->assertRedirect('/user/confirm-password')` *(Review Focus 4)*
  - `profile lists the user's passkeys` → create one via `$user->passkeys()->create([...])` with a minimal `credential` array and unique `credential_id`, `get('/profile')->assertSee($name)`
  - `users can delete their own passkey` → with `withSession(['auth.password_confirmed_at' => time()])`, `delete(route('passkey.destroy', $passkey))->assertRedirect()`, model missing
  - `users cannot delete another user's passkey` → `assertForbidden()` *(Review Focus 3)*
- [ ] **Step 2: Run** → FAIL.
- [ ] **Step 3: Server side:** add `Features::passkeys(['confirmPassword' => true])` to `config/fortify.php`; publish and keep the passkeys migration; update `User`. Add `PASSKEYS_USER_HANDLE_SECRET=` with a comment to `.env.example` ("defaults to APP_KEY; set it before rotating APP_KEY or existing passkeys stop matching").
- [ ] **Step 4: Browser side:** `npm install @laravel/passkeys`. `resources/js/passkeys.js` exports `initPasskeys(): void`, called from `app.js`. It: hides `[data-passkey-login]` and `[data-passkey-register]` when unsupported *(Review Focus 2)*; on login, starts `autofill()` (email input gets `autocomplete="username webauthn"`) and wires the button to `verify({ remember })` reading the remember checkbox; on success `window.location.assign(response.redirect ?? '/dashboard')`; on register submit calls `register({ name })` then `window.location.reload()`; shows `error.message` in the nearest `[data-passkey-error]`, never throws.
- [ ] **Step 5: Views:** login page gets "Sign in with a passkey" button above the password form. `profile/partials/passkeys.blade.php`: table of `auth()->user()->passkeys` (name, created, last used) each with a DELETE form (`route('passkey.destroy', $passkey)`), and an "Add a passkey" form with a name input. Status flashes `passkey-registered` / `passkey-deleted` shown.
- [ ] **Step 6: Run** all checks → pass. Then a manual check in a browser (Chromium with a virtual authenticator via Playwright's CDP `WebAuthn.enable` + `WebAuthn.addVirtualAuthenticator`, against `php artisan serve` with `APP_URL=http://localhost:8000`): register, add passkey, log out, log in with passkey. Record the result.
- [ ] **Step 7: Commit** `"Enable Fortify passkeys with login and profile UI"`.

### Task 5: Docs

**Files:**
- Modify: `README.md`, `CHANGELOG.md`, `docs/superpowers/plans/2026-08-05-laravel-starter-kit-design.md`, `composer.json` (`description`), README intro line

- [ ] **Step 1: README:** intro no longer says "no frontend framework opinion"; say Blade + Bootstrap, Fortify auth with passkeys. New "Authentication" section: what's on, where the views/actions live, the `APP_URL` must equal the origin users browse (tunnel hostname included) for passkeys, `PASSKEYS_USER_HANDLE_SECRET`, how to enable 2FA (one line in `config/fortify.php` + write the views), and "Removing auth": `composer remove laravel/fortify`, delete `app/Actions/Fortify`, `app/Providers/FortifyServiceProvider.php` (and its `bootstrap/providers.php` line), `config/fortify.php`, `resources/views/{auth,profile,dashboard.blade.php}`, `resources/js/passkeys.js` and its import, the passkeys migration, the `PasskeyUser` bits on `User`, `npm uninstall @laravel/passkeys`.
- [ ] **Step 2: CHANGELOG** under Unreleased → Added (Fortify auth + passkeys, dashboard, profile) and Changed (Tailwind → Bootstrap; projects already built from the kit keep Tailwind unless they switch).
- [ ] **Step 3: Original design doc:** change the "No frontend stack (Inertia, React, Tailwind)" non-goal to "No SPA framework (Inertia, React, Vue, Livewire); Blade + Bootstrap is the default", pointing at the new spec.
- [ ] **Step 4: Run** `npx biome ci resources/` and `composer test` once more → pass.
- [ ] **Step 5: Commit** `"Document default Fortify auth and Bootstrap"`.
