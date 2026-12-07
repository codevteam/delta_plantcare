# Completed Baseline — 2026-11-14

This file is historical. It does not contain active work items. Check the current code and tests before relying on any baseline claim.

## Runtime and architecture

- Laravel, PHP, Node, MySQL, and Mailpit run through the project Docker Compose stack.
- SQLite is supported for tests and single-user configurations; the online runtime can use MySQL.
- Browser local data uses SQLite WASM on OPFS where supported, with a compatibility fallback.
- The local sync foundation includes a mutation outbox, stable client identifiers, retries, idempotency, merge handling, and server canonical responses.
- Secure server sessions, CSRF protection, rate limits, and baseline security headers are in place.
- Local workspace encryption uses AES-256-GCM with an Argon2id-derived key. Authentication credentials are not stored in local workspace storage.

## Authentication and shared application shell

- The dashboard is the primary landing page.
- Sign-in and registration support username, mobile, and email identifiers according to the active account flow.
- Profile, password update, and recovery flows exist; Mailpit is used to inspect recovery email during development.
- The shared application shell supports `fa`, `en`, `ar`, `de`, and `fr`, with basic RTL/LTR direction.
- Guest and signed-in workspaces share the main navigation and core plant-care pages.

## Core capabilities

- Plant and fertilizer CRUD and curated plant/fertilizer catalog selection.
- Care rules, due tasks, dashboard summaries, and day/week/month calendar views.
- Calendar, timezone, and seasonal settings.
- CSV task import/export and initial onboarding for locale/calendar, plant selection, and guided navigation.
- Inventory and resource-center work were added after this baseline; see later work-log entries.

## Verification recorded at baseline

- PHP feature suite, client tests, and frontend build passed before the next development phase.
- Development CSP supports Vite and the development browser logger without weakening production policy.
- Unused datepicker packages were removed and the baseline dependency audit was clean at that time.

Historical results do not establish the current release state. Current open issues and their verification status are in `../todo.md` and `../work-log.md`.
