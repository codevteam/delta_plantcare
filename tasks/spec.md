# Product Specification

**Status:** Active product contract. The current implementation and automated tests must be checked before treating any behavior as verified. Open work is tracked in `todo.md`.

## Product promise

Users can manage plants and care schedules without an account or network connection. Signing in is optional and exists to synchronize a local workspace with the user's account. No guest data is uploaded without explicit approval.

## Workspace modes

| Mode | Required behavior |
|---|---|
| Guest, offline | Core plant, care, task, inventory, and settings features use local storage. |
| Guest, online | Same local behavior; network availability alone never uploads the workspace. |
| Signed in, offline | Local changes remain queued in the outbox. |
| Signed in, online | Approved synchronization exchanges local and account records and stores server canonical responses. |

Before first sync, show a centered dialog that clearly explains that synchronization exchanges data between this device and the signed-in account. Require explicit approval before sync uploads local workspace data or downloads account workspace records. Choosing “Later” must leave the local workspace usable and perform no synchronization. The base version provides the existing Later/Merge choices; record-level previews and reset/replacement choices are future-version work.

## Core records and behavior

- A plant belongs to one workspace and may have multiple care schedules.
- A schedule records its activity, period, warm/cold intervals, optional notes, and optional linked inventory.
- The current inventory categories are fertilizer and growing medium. Shared inventory behavior must remain extensible.
- Curated plants, fertilizers, and growing media are available from the resource center. Adding a catalog entry for a guest creates local data.
- Account synchronization of local catalog selections still requires the normal sync consent.
- A task is one occurrence of a schedule and has a stable identity independent of its display text.
- Completing, rejecting, or postponing a task affects only that occurrence. Postponement preserves the original occurrence identity.
- Deleting a plant must not leave visible orphan tasks or rules. Synchronized deletion uses tombstones.
- Completed care history remains available when future schedule occurrences are regenerated.

## Task display contract

- Dashboard and calendar display the same canonical tasks for a matching date, timezone, and filter.
- Summary counts must agree with the cards after local data hydrates.
- Calendar links preserve `task_id` or `client_uuid` and canonical due date; they must not search by plant name alone.
- Future and current tasks may be rejected; past task rules are enforced consistently by local and server paths.
- A missing plant relationship must never be rendered as a misleading unnamed plant.

## Settings

- Supported calendars: Solar Hijri, Lunar Hijri, and Gregorian.
- Supported locales: Persian (`fa`), English (`en`), Arabic (`ar`), German (`de`), and French (`fr`).
- Persian and Arabic use RTL; English, German, and French use LTR.
- Timezone is an IANA timezone identifier. `Asia/Tehran` is the initial default.
- Schedule horizon defaults to 365 days, accepts 1–1095 days, and rejects values outside this range.
- The care-plan warning defaults on and may be disabled.
- Each of 12 months has exactly one warm/cold state. Restore-defaults recomputes the system season assignment; custom assignments persist.
- Guest settings persist in LocalStore and must hydrate the form and page locale consistently after every route visit. Signed-in settings load from the account record and must not be overwritten by guest preferences.

## Dates and recurring schedules

- Persist canonical Gregorian ISO dates; format and parse according to selected calendar and locale.
- Compute recurrence using the workspace timezone. The schedule end date is inclusive.
- Start date is required and must not follow the end date.
- Regeneration is idempotent and preserves completed historical occurrences.
- Test timezone day boundaries, leap/month/year transitions, and daylight-saving boundaries.

## Localization contract

Every application-owned string must be translated in all supported locales, including navigation, form labels, descriptions, hints, empty/error/success states, catalog copy, modal copy, button text, task types, statuses, and JavaScript-generated messages. User-entered values, scientific names, product labels, and standard technical identifiers are data and may remain untranslated.

The selected preference, visible language, `<html lang>`, and direction must agree after initial load, save, reload, redirect, and navigation. Validation messages must use the active locale and be programmatically associated with the field.

## Interface and accessibility

- Every operation gives understandable idle, loading, success, and error feedback. Recoverable failures offer retry.
- Keep forms open and preserve values on error; close dialogs only after confirmed persistence.
- Dialogs are centered in the viewport, limited to a usable width, and keyboard accessible.
- Inputs have labels; errors use `aria-invalid` and `aria-describedby`; focus moves to the first invalid control.
- Cards and calendar events support keyboard navigation and visible focus.
- Core routes are reviewed at 320, 375, 768, 1024, and 1440px in RTL and LTR. No clipped controls, overlapping labels, or unintended horizontal page scroll.

## Privacy and security

- Local private data uses the documented encryption policy. Credentials and session tokens are never persisted in LocalStore.
- All account writes are validated and scoped to the owner.
- Login/recovery and sync are rate-limited and safe against duplicate requests.
- Imports and user input are untrusted; sanitize output and validate server-side.

## Release criteria

Release requires passing focused and full tests, a successful build, supported database migration checks, guest and authenticated browser flows, all locale/calendar settings, and responsive verification. Production email and encrypted backup providers must be selected and exercised before their corresponding features are claimed complete.
