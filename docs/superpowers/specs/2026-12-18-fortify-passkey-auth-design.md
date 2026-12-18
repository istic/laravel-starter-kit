# Default auth: Fortify with passkeys

## Intent

Every app built from the kit should start with working sign-in, so each new
project doesn't have to wire up auth from scratch. Passkeys are on by default
as the modern, phishing-resistant way to sign in.

## Goals

- Fortify installed and configured, with login, registration, password
  reset, email verification, password confirmation, profile update and
  password update turned on.
- Fortify's passkeys feature turned on: users add, name and delete passkeys
  from their profile, and sign in with one from the login page (a button,
  plus browser autofill on the email field).
- Plain Blade + Bootstrap 5.3 pages for each flow (a simple layout in the
  spirit of Breeze's), with `@laravel/passkeys` doing the browser-side
  WebAuthn ceremonies. A small `/dashboard` as the post-login landing page,
  with a navbar whose user dropdown uses Bootstrap's own JS (no Alpine).
- Tailwind removed from the kit: drop `tailwindcss` and `@tailwindcss/vite`,
  add `bootstrap`, and rewrite the welcome page in Bootstrap. Bootstrap's
  precompiled CSS is imported via Vite (no Sass). Dark mode follows the
  system setting via `data-bs-theme`.
- Pest feature tests for every flow, including the passkey routes.
- README, CHANGELOG and the kit's design doc updated.

## Non-goals

- Passwordless accounts. Passwords stay; passkeys are an extra way in, so
  account recovery remains the ordinary password reset.
- Two-factor (TOTP) UI. The feature stays off; enabling it is one line in
  `config/fortify.php` plus pages a project writes itself.
- Inertia/React/Vue/Livewire. Blade only.
- Sass build pipeline; projects customise Bootstrap through its CSS
  variables.
- An installer prompt to opt out. Removal is documented instead.

## Anti-goals

- Auth that silently fails behind the tunnel or in production because the
  WebAuthn relying party / allowed origins don't match `APP_URL`.
- Breaking the kit's existing `/version`, Matomo, OTEL or CI wiring.

## Constraints

- Laravel 13, PHP 8.3, Pest 4, Larastan level 4, Pint, Biome.
- Fortify 1.45 depends on `laravel/passkeys` ^0.3 (pre-1.0; API may change).
- The kit's design doc lists "no frontend stack" as a non-goal; this change
  narrows that to "no SPA framework" — Blade + Bootstrap are now the kit's
  default. Tailwind is removed (Nicholas's preference); the CHANGELOG notes
  that projects already built from the kit keep Tailwind unless they switch.

## Approaches

1. **Breeze (Blade stack) + `laravel/passkeys` bolted on.** Ready-made pages,
   but Breeze is marked legacy ("for Laravel 11.x and prior"), has no passkey
   support, and copied code never receives security fixes. Rejected.
2. **Fortify + own Blade pages (chosen).** Fortify is maintained, has passkeys
   built in, receives fixes via Composer/Dependabot, and keeps the kit mostly
   back-end. Cost: we own a handful of Blade pages.
3. **Fortify headless, no pages.** Least opinion, but a new project still has
   to build every page before anyone can log in, which defeats the intent.

Picked: 2, by Nicholas, after comparing Breeze and Fortify. Styling:
Bootstrap instead of Tailwind, by Nicholas.

## Left to the builder

- Exact page markup and component structure (Blade components are fine).
- Passkey config defaults (relying party ID derived from `APP_URL`), set via
  env with documented `.env.example` entries.
- How the JS is split (e.g. `resources/js/passkeys.js` imported from
  `app.js`).
- Whether to keep the Instrument Sans font or use Bootstrap's system font
  stack.
- Removal instructions wording in the README.
