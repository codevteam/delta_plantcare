# Offline and Online Synchronization Decisions

**Status:** Accepted baseline, 2026-11-12. Change this decision only through a new dated architecture decision.

## Context

Users must be able to maintain plants and care schedules without an account or internet connection. Account login exists to synchronize a local workspace, not to unlock core use. Local content must not be sent to a server without the user's explicit approval.

## Decisions

### Local workspace

- SQLite WASM on OPFS is the primary browser storage target.
- `LocalStore` keeps domain code independent of the browser storage engine.
- A compatibility fallback may be used when OPFS/WASM is unavailable.
- Private local data is encrypted with AES-256-GCM. The key is derived with Argon2id from the separate local unlock secret and a random salt.
- Passwords, password hashes, session tokens, and derived keys are not persisted in LocalStore. The derived key exists only in memory while the workspace is unlocked.
- Losing the local unlock secret without an encrypted backup makes encrypted local data unrecoverable; the interface must explain this before enabling that protection.

### Authentication and consent

- A guest workspace has no server user identity.
- Online sessions use secure, HttpOnly, SameSite cookies; no long-lived bearer credential is kept in local storage.
- Login and registration are online operations. Core guest use remains available offline.
- Before first account synchronization, show a dialog explaining that data will be exchanged between the local workspace and the account. No synchronization request begins before explicit approval. Choosing Later defers all synchronization while keeping local work usable.
- Base-version scope clarification (2026-12-07): the agreed choices are Later and Merge. Record-level previews and reset/replacement choices were not part of the base scope and are deferred to a future product decision.

### Outbox and identity

- Every local mutation has a stable `client_uuid` and unique `operation_id`.
- The outbox retries safely; duplicate delivery must be idempotent.
- Server responses are canonical and replace the corresponding local mutation.
- All timestamps used for conflict resolution are normalized to UTC. Server time handles device clock skew and breaks ties.

### Conflict resolution and deletion

- The current merge policy selects the newest valid client update; server time is the final tie-breaker.
- A tombstone and watermark preserve deletion across devices. The UI must not turn a deleted plant's task into an unnamed task.
- Completed care history is retained when a schedule changes. A future policy that needs field-level conflict resolution must be recorded separately.

## Rejected alternatives

- **Direct localStorage for domain data:** lacks suitable transactions, relational queries, capacity, and encrypted outbox behavior.
- **Persisting credentials locally:** would expose reusable authentication material when a device is compromised.
- **Trusting device time alone:** clock skew can make newer changes appear older.
- **Automatic upload for every guest:** violates the offline-first privacy boundary.

## Consequences and validation

- Local storage, encryption, outbox, idempotency, consent, and tombstone behavior all require regression coverage.
- Test both SQLite and MySQL server configurations and the supported local-storage runtime.
- Encrypted export, integrity checking, preview, and recovery are required before production backup/restore is considered complete.
- The simple newest-change policy can select an unintended value; audit history and a backup before first sync reduce that risk.
