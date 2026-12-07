# Architecture Decisions

This file records current architecture constraints. A material change to an accepted decision should be recorded as a new dated decision rather than silently changing its meaning.

## Application and deployment

- Laravel serves the web application and account-backed API.
- The supported development stack is Docker Compose: PHP 8.4, Node 22, MySQL 8.4, and Mailpit.
- Tests use SQLite in-memory where configured. Runtime database support must not depend on MySQL-only behavior unless explicitly documented and tested.

## Workspace ownership

- Each account owns its own server records; the current product does not define shared teams or roles.
- Guest records belong to a local workspace and are never uploaded automatically.
- Online writes require authentication, server validation, and owner scoping.

## Canonical dates

- Dates are stored in Gregorian ISO form.
- Locale and calendar choice affect display and input, not identity or storage format.
- Schedule calculations use the workspace timezone and must cover daylight-saving transitions and date-only events.

## Local storage and synchronization

- The browser LocalStore uses SQLite WASM on OPFS when supported. A compatibility fallback may be used when required.
- Local data mutations have stable `client_uuid` and `operation_id` values for idempotent synchronization.
- The outbox is the durable record of pending local writes.
- The server returns canonical records; clients store the canonical result locally.
- Conflict resolution currently favors the newest valid update with server time as a tie-breaker.
- Deletions that must propagate use tombstones and watermarks. A missing relationship must not cause orphan records to appear as unnamed entities.

## Task identity and recurrence

- A recurring schedule and each generated task occurrence have distinct stable identities.
- Task actions target an occurrence identity, not a display label or plant name.
- Rescheduling must retain a link to the original occurrence so dashboard and calendar agree.
- Completed history is immutable during future schedule regeneration.

## Resource catalog and inventory

- Curated catalog data is separate from user-owned inventory.
- Inventory supports extensible categories; current categories are fertilizer and growing medium.
- Catalog-to-inventory actions create local records for guests. Account synchronization requires explicit consent.
- A scientific source must correspond to the specific catalog species or resource it supports.

## Security boundaries

- Authentication uses secure server-side sessions; no long-lived credential is stored in LocalStore.
- Local privacy encryption uses AES-256-GCM and derives a key with Argon2id where local encryption is enabled.
- Initial account synchronization requires explicit approval before data exchange. The base version uses Later/Merge choices; detailed workspace previews and reset/replacement flows are deferred to a future product decision.
- See `doc/2-offline-online-sync-decisions.md` for sync and local storage rationale.
