# Changelog

Notable changes to the starter kit, newest first. Add an entry under
**Unreleased** with every change worth knowing about when updating a project
built from the kit; group entries as Added / Changed / Fixed.

The kit has no tagged releases yet, so earlier entries are grouped by date.

## Unreleased

### Added

- Sign-in with Laravel Fortify: log in, registration, password reset, email
  verification and password confirmation, as Blade + Bootstrap pages, plus a
  verified-only `/dashboard` and a `/profile` page for name, email and
  password. Two-factor is available in Fortify but off.
- Passkeys, on by default: sign in from the login page (button or the email
  field's autofill), and add or remove passkeys on the profile page after
  confirming the password. Passwords keep working. Passkeys only work when
  people browse the app at exactly `APP_URL`; set
  `PASSKEYS_USER_HANDLE_SECRET` before rotating `APP_KEY`.
- A Playwright browser test (`npm run test:browser`, also run in CI) that
  adds a passkey, signs in with it and removes it using Chromium's virtual
  authenticator.
- Matomo analytics: `App\Services\MatomoService` finds or creates the Matomo
  site for `APP_URL`, ensures goals from `config('services.matomo.goals')`
  exist, and caches the result. Enabled by `MATOMO_URL` and
  `MATOMO_AUTH_TOKEN`. The tracker renders via `@include('partials.matomo')`,
  with `trackPageView` / `trackEvent` / `trackGoal` helpers in
  `resources/js/matomo.js`. API calls time out after 2s connect / 5s total,
  and failed lookups are cached for five minutes.
- This changelog.

### Changed

- Bootstrap 5.3 replaces Tailwind. `tailwindcss` and `@tailwindcss/vite` are
  gone, pages share `layouts/guest` and `layouts/app`, and dark mode follows
  the OS setting via `data-bs-theme`. Projects already built from the kit keep
  Tailwind unless they switch themselves.
- The `istic/shared-workflows` callers (`auto-rebase-dependabot.yml`,
  `auto-merge-dependabot.yml`) pin `@v1` instead of `@main`. The README has a
  new "Shared workflows" section on which shared workflows to use and how.

- CI no longer runs on `pull_request` `edited` events. A title or description
  edit created a new run on the same commit with `test` skipped, and a skipped
  job counts as passing for required checks, which could hide an earlier test
  failure. Retargeting a PR's base branch no longer re-runs CI on its own; push
  a commit or re-run the workflow instead.

### Fixed

- The production image builds assets on `node:24-alpine` (LTS) instead of
  `node:25-alpine`, which stopped getting updates on 1 June 2026.
  Dependabot no longer proposes Node major-version bumps for the Docker
  images, since it twice moved this to an odd-numbered, short-lived release;
  move Node majors by hand, to an LTS release.

- The Dependabot auto-merge caller is renamed to `auto-merge-dependabot.yml`.
  It runs on `pull_request` (GitHub blocks `pull_request_target` on public
  repos), gates on the PR author rather than `github.actor`, and grants every
  permission the shared workflow requests (`checks`, `statuses` and
  `actions: read` were missing, so every run ended in `startup_failure`). It
  passes `REBASE_TOKEN` to the shared workflow as `MERGE_TOKEN`, so its merges
  trigger other workflows: CI on the `dependabot-updates` aggregate PR, and
  `dependabot-main-release.yml` for security updates merged into `main`.
  Projects built from the kit need `REBASE_TOKEN` set as both an Actions and a
  Dependabot secret.
- `MatomoService` caches under a key derived from `APP_URL`, `APP_NAME`,
  `MATOMO_URL`, `MATOMO_AUTH_TOKEN` and the configured goals, so changing any
  of them takes effect at once instead of serving the old site ID or a cached
  failure until the TTL expires.
- `MatomoService` provisions under a cache lock, so two requests that miss the
  cache at once can't create duplicate Matomo sites or goals. A request that
  waits more than 10 seconds for the lock renders without the tracker and
  caches nothing.
- Security updates for the 54 advisories `composer audit` reported against 11
  packages, via the `dependabot-updates` aggregate: `laravel/framework`
  13.43.0 → 13.48.0, the Symfony 7.4 components (`http-foundation`,
  `http-kernel`, `mime`, `routing`, `mailer`, `error-handler`) → 7.4.27,
  `guzzlehttp/guzzle` 8.5.2 → 8.8.1, `league/commonmark` 2.10.7 → 2.10.15,
  `nesbot/carbon` 3.15.1 → 3.16.0 and `vlucas/phpdotenv` 5.8.0 → 5.8.1.
  `composer audit` is clean afterwards. Projects built from the kit should run
  `composer update` within their existing constraints.

## 2026-10-29

### Added

- Favicons and app icons generated with `@istic-co/annealer` (#37).

### Changed

- Dependabot dependency updates (#16).
- README: Cloudflare tunnel certificate zone-scoping and Vite mixed-content
  gotchas.

## 2026-09-19

### Added

- Auto-merge and release for Dependabot PRs that target `main` (#15).

## 2026-08-11

### Added

- `DEPLOY_NOOP` repo variable, so CI can pass without a real deploy target (#3).
- PHPStan (Larastan) and Biome checks (#2).
- Lockfiles regenerate automatically when `dependabot-updates` merges into
  `main`.

### Changed

- Sessions default to Redis (#2).

## 2026-08-10

### Added

- Default pre-commit config: Pint, Composer validate, actionlint,
  detect-secrets, graphify.

### Fixed

- CI concurrency-group regression.
- `PHP_EXTENSIONS` is passed through to the Sail build.
- README quickstart and Getting started instructions.

## 2026-08-07

### Fixed

- Code-review findings: a credential leak, CI and Dependabot bugs, and silent
  failures.
- `APP_NAME` is passed to the Docker build so CI-built images report the right
  OTEL `service.name`.

## 2026-08-06

Initial kit, scaffolded from Laravel 13.

### Added

- `GET /version` endpoint backed by `config/version.php`.
- Production Dockerfile (PHP-FPM, with the Vite build in a Node stage).
- OpenTelemetry: PHP auto-instrumentation on the backend, and
  `@istic-co/otel-browser-errors` in the Vite entry point.
- Sail dev stack (PHP 8.4, matching production) and a dev-only Cloudflare
  tunnel.
- CI/CD, release and Dependabot workflows, with default-deny `permissions`.
- Pest tests, with Pint and Pest Composer scripts.
- Kit setup README.
