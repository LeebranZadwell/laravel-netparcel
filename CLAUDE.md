# CLAUDE.md

Instructions for Claude when working in this repository.

## What this is
- `leebranzadwell/laravel-netparcel`: a **Laravel package** (not an application) for the netParcel JSON API: rates (courier and LTL), shipments and labels, order lookups and cancellations.
- Namespace `LeebranZadwell\Netparcel`. Supports PHP 8.2+ and Laravel 11, 12 and 13.
- Extracted from projecttool's `App\Helpers\NetparcelHelper`. The API reference is the netParcel JSON API Developer Guide v1.9.
- Design notes and decisions live in `docs/DESIGN.md`. Add a dated entry under "Decisions" for any notable choice.

## Layout
- `src/NetparcelServiceProvider.php`: config and the client binding.
- `src/Netparcel.php` + `src/Facades/Netparcel.php`: the public API (`rate`, `ship`, `order`, `cancel`, `send`).
- `src/Packaging/`: packaging_information normalisation and NMFC freight class.
- `src/Responses/`: response objects. `src/CustomsInvoice.php`: customs invoice builder.
- `config/netparcel.php`. `tests/`: Orchestra Testbench, `Http::fake()` with JSON fixtures in `tests/Fixtures/`.

## Branching workflow (always follow)
1. Work on `develop` once it exists; `main` is the branch host apps install (`dev-main`).
2. Never commit to or merge into `main` unless the user explicitly asks; releases (and version tags) are done by a human.
3. Before pushing, run the full check suite (see below). Every check must pass.
4. If a check fails and you can't fix it, **don't push**. Report what failed and why, and ask how to proceed.
5. If the checks can't be run at all, say so plainly. Never report unrun checks as passing.

## Checks (must pass before pushing)
- Tests: `composer test`
- Static analysis: `composer qa` (PHPStan via Larastan + PHPMD)
- Code style: `vendor/bin/pint --test` (run `vendor/bin/pint` to fix)

## Package conventions
- **No host-app assumptions.** Never reference `App\...` classes or app config from `src/` or `config/`. Anything the host app must provide goes in `config/netparcel.php`.
- **Config:** read settings with `config('netparcel.*')`. Only `config/netparcel.php` may call `env()`. New settings need a sensible default and a comment.
- Go through the `Http` and `Cache` facades so host apps can `Http::fake()`.
- **Never call the live Netparcel API in tests.** Netparcel's test environment doesn't reliably rate or label; use `Http::fake()` and fixtures.
- **Public API:** the facade, response object methods, config keys. Note breaking changes in `CHANGELOG.md`.
- Follow Laravel conventions and PSR-12 (enforced by Pint).

## Commit messages
- Imperative mood, under 72 characters for the subject.
- Add a body explaining *why* when the change isn't obvious.

## When unsure
- Ask before deleting files, changing dependencies in `composer.json`, or changing `phpstan.neon` / `phpmd.xml`.
- Never commit `.env` files, API credentials, or other secrets.
- Add notable changes to `CHANGELOG.md` under "Unreleased".
