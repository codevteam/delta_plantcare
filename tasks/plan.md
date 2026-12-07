# Delivery Plan

## Objective

Bring the offline-first plant-care application to a release-candidate state with trustworthy task behavior, complete five-language coverage, explicit synchronization consent, and usable mobile layouts. The completed baseline is summarized in `archive/2026-11-14-completed-baseline.md`; do not repeat it without new evidence.

## Current baseline

- The stack is Laravel/PHP 8.4, Node 22, MySQL 8.4, and Mailpit under Docker Compose.
- Guest data is stored locally. Authenticated sync and server-side ownership are separate concerns.
- Current inventory categories are fertilizer and growing medium. Curated content is exposed through the resource center.
- Settings include three calendars, five locales, timezone, a 1–1095 day schedule horizon (default 365), a care-plan warning, and warm/cold month assignments.
- Automated status from the 2026-11-24 audit: 109 Laravel tests passed (578 assertions), 65 client tests passed, and the Vite production build succeeded. These results do not replace authenticated browser testing.

## Release work sequence

### Phase 1 — Close verified P1 behavior gaps

1. **Localization and preference hydration**
   - Reconcile guest LocalStore preferences with server-rendered locale and direction on every route, including first load and return navigation.
   - Audit Blade, JavaScript, catalog content, validation, task/status text, and dialogs in `fa`, `en`, `ar`, `de`, and `fr`.
   - Acceptance: visible application-owned copy, `html lang`, `dir`, and selected preference agree after save, reload, route changes, and local-store hydration.

2. **Task data consistency and navigation**
   - Compare task summary counts, task cards, and calendar day events after LocalStore hydration.
   - Verify a calendar event opens the exact task occurrence by stable identity, and that actions work from the destination.
   - Acceptance: one canonical task source drives dashboard counts/cards and calendar results; deep links preserve task identity and the selected date.

3. **Authenticated and consent flows**
   - Test account settings, logout/login, the existing Later/Merge consent choices, retries, and a second device using a dedicated test account.
   - Acceptance: no local data is sent before approval; approved sync is idempotent; server data is owner-scoped; returning account settings show persisted values.

4. **Mobile usability and accessible forms**
   - Correct narrow-screen label collisions and unintended horizontal scrolling.
   - Review long text, touch targets, dialogs, date-range picking, focus order, keyboard use, and inline errors.
   - Acceptance: core routes remain operable at 320 and 375px in RTL/LTR, without clipped controls or overlapping navigation.

### Phase 2 — Data and recovery reliability

- Verify species/source pairs in the plant catalog and remove or correct any mismatched reference.
- Add visible loading/retry/error behavior to catalog lazy loading.
- Exercise timezone boundaries, date-only tasks, calendar adapters, and daylight-saving transitions.
- Test plant and inventory forms for duplicate submission, validation retention, success feedback, delete, and stock-state recovery.
- Complete recovery-email delivery and rate-limit tests in Mailpit. Choose and verify the production mail provider before release.

### Phase 3 — Release validation

- Run the full PHP and client suites, frontend build, dependency audits, and SQLite/MySQL migration checks.
- Test guest offline, guest online without sync, authenticated online/offline, approved sync, rejected/cancelled sync, retry, and logout/login.
- Perform browser checks across all five locales and widths 320, 375, 768, 1024, and 1440.
- Resolve every P1; document remaining P2 issues and get a product decision before release.
- Record exact evidence in `tasks/work-log.md` and prepare an operational deployment/backup runbook.

### Phase 4 — Product expansion backlog

Deliver each future capability as a vertical slice: schema/migration → validation/API → local store/sync → interface → focused tests → documentation.

1. Plant locations and environmental observations (initially manual; sensor connection remains out of scope).
2. Recorded care operations and rule-based recommendations using verified environmental inputs.
3. Plant health, pest, and disease history.
4. Multiple greenhouse areas/zones and previewable group actions.
5. Inventory expiry, low-stock warnings, reports, and encrypted export/import/backup.
6. Design a future sync review/reset flow, including any record-level preview, replacement scope, and recovery guarantees.

## Shared acceptance gates

- A focused regression test covers changed behavior and important failure paths.
- Validation, persistence, localization, and accessibility agree between client and server.
- Relevant full suites and build pass; browser work is verified visibly where applicable.
- Private data stays in the correct local workspace or account scope.
- Task identity and history survive recurrence, rejection, postponement, deletion, and sync.
- Documentation, active tasks, and work-log evidence are updated in English.
