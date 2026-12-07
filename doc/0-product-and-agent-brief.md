# Green Home Product and Agent Brief

## Product goal

Green Home helps an individual keep a reliable record of plants and their care. A user can create a device-local workspace without an account or network connection. An account is optional and is used to synchronize that workspace across devices.

The application supports Persian (`fa`), English (`en`), Arabic (`ar`), German (`de`), and French (`fr`). Every application-owned label, message, validation error, status, navigation item, empty state, modal, notification, and static catalog description must be translated. User-entered names and notes, scientific names, product labels, and standards-based identifiers such as IANA timezone IDs are data and may remain in their original form.

## Product scope

### Current core

- Plant library and user plant records.
- Care schedules for watering, fertilizing, growing-medium changes, pruning, and other supported activities.
- Generated care tasks shown consistently on the dashboard and calendar.
- Inventory records for fertilizers and growing media, including stock status.
- A resource center for curated plant, fertilizer, and growing-medium references.
- Guest and authenticated workspaces, settings, export/import, and optional account sync.
- Responsive browser experience with RTL and LTR layouts.

### Planned extensions

- Plant locations and environmental observations.
- Health, pest, and disease history.
- More inventory categories, expiry alerts, reports, and encrypted backup/restore.

Connected sensors, social/team workspaces, and production email or backup-provider selection remain out of scope until separately specified.

## User and storage modes

| Mode | Behavior |
|---|---|
| Guest, online or offline | Core features use the local workspace. Network availability does not enable silent upload. |
| Signed-in, offline | Local changes are queued for later synchronization. |
| Signed-in, online | Local and server records synchronize after the user has approved connecting the workspace. |

The user must explicitly approve the initial merge/synchronization and any destructive reset. The interface explains which workspace is kept, merged, or reset before the action.

## Domain model and rules

- A plant belongs to one workspace. A workspace may be local or account-backed.
- A care schedule belongs to a plant, has a stable client identity, an activity type, start/end dates, warm/cold intervals, and optional notes or linked inventory.
- Each generated occurrence has its own stable identity and canonical due date. Completing, rejecting, or postponing one occurrence must not corrupt other occurrences in a recurring schedule.
- Fertilizer and growing-medium inventory records share common inventory behavior but retain category-specific fields.
- Catalog records are curated reference data. User-owned records are never overwritten by catalog changes.
- A plant catalog entry must pair the correct species identity, common name, scientific name, and source. Do not display a source that describes a different species.
- Missing/invalid relationships must be handled without crashing or inventing a plant name.
- A completed task remains in history. Deletion that must synchronize uses a tombstone and does not silently erase history.

## Dates and schedules

- Persist dates in Gregorian ISO form and compare dates using the configured timezone.
- The display calendar can be Solar Hijri, Lunar Hijri, or Gregorian; the calendar choice does not change canonical stored dates.
- A schedule end date is inclusive. Start must be on or before end.
- The configured schedule horizon defaults to 365 days and is limited to 1–1095 days.
- Recurrence generation is idempotent. Regeneration preserves completed history and changes only future open occurrences.
- Dashboard and calendar counts must be derived from the same canonical task set for the same date and filters.

## Localization and accessibility

- Use the active locale consistently on every route and after reload, redirect, or return navigation.
- `html lang` and `dir` must agree with the selected locale (`ar` and `fa` are RTL; the other supported locales are LTR).
- Do not rely on browser-native English validation when the application can provide a localized, field-linked message.
- Forms need labels, inline errors, `aria-invalid`, focus on the first invalid field, and retained values after a failed save.
- Actions need visible loading, success, error, retry, and empty states appropriate to the operation.
- Dialogs are centered in the viewport, sized to their content, keyboard operable, and usable at 320px wide.
- Core pages must be reviewed at 320, 375, 768, 1024, and 1440 CSS pixels, in both RTL and LTR.

## Security and privacy

- Authentication uses secure server sessions. Never persist passwords, password hashes, session tokens, or derived encryption keys in browser storage.
- Validate and authorize every account-backed write on the server and scope every query to the authenticated owner.
- Guest data must not be transmitted to the account service before explicit consent.
- Protect login, registration, recovery, and synchronization against abuse and duplicate operations.
- Treat imported files and all user-entered content as untrusted input.

## Development agent instructions

1. Read `tasks/README.md`, the product specification, the active plan, the open task list, and relevant architecture decisions before starting.
2. Reuse existing patterns and inspect package versions before relying on APIs.
3. For behavior changes, add or update focused regression coverage before implementation, then run the focused and relevant full suites.
4. Do not mark work complete without a concrete test, build, or browser result.
5. Record goal, changed files, commands/results, risks, and next steps in `tasks/work-log.md`.
6. Keep all maintained documentation and task files in English. Keep task lists free of completed items; record completed work in the archive and work log.
