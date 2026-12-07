# Open Work

Only unfinished work belongs here. Completed work is summarized in `archive/` and `work-log.md`. Do not re-add archived tasks without fresh evidence.

## P1 — Release blockers

### Authenticated account and synchronization verification

- 2026-12-07 browser continuation: created a synthetic account on isolated `127.0.0.1` storage, verified settings persistence, logout/login, Later, and approved merge. Found and fixed a privacy bug where Later was treated as sync approval on a later page load. After the fix, a second synthetic plant stayed local until a fresh session explicitly selected Merge; then both plants appeared once on the account. Per the clarified base scope, record-level preview and reset/replacement choices are future-version work, not P1 blockers. Password recovery email delivery, correct URL, valid one-time reset, expiration, and rate limiting are covered; cross-device server behavior and account preference isolation now have integration/regression coverage. Keep P1 open for a real separate-browser visual check and production mail provider setup.

- Complete a real browser check on a genuinely separate profile/device. The API integration test now verifies device A's merged plant appears once in device B's bootstrap while excluding another user's plant.
- Password recovery email delivery and reset-link URL are verified in Mailpit at the published `localhost:18080` origin. Automated feature tests verify a successful one-time reset, reject expired tokens, preserve the old password on failure, and throttle repeated requests. Select a production email provider before release.
- 2026-12-07 follow-up: fixed the browser `fetch` receiver that prevented all default authenticated sync requests. After explicit merge approval, 10 synthetic plants reached the account and were visible in the account plant list after reload; account settings also retained their server values. Logout/login was verified in the later isolated-account run. Guest preferences are now prevented from changing authenticated display settings and have regression coverage. Keep this P1 open for a genuine separate-browser visual check and production email provider setup; password recovery checks are recorded below. Reset/cancel choices are outside the clarified base scope.

## P2 — Quality and usability

### Responsive interface and dialogs

- Recheck RTL dashboard at the default 1128px browser viewport: the visual capture showed right-edge content clipping; measure the cause and verify the fix.
- Translate the plant-care warning shown in English authenticated plant cards; the visual account review still rendered that app-owned warning in Persian.

- Fix the English mobile bottom-navigation labels at 320px: “Greenhouse” and “Inventory” nearly touch/overlap within 58px navigation slots. Reconfirmed during the dashboard/calendar visual check.
- Remove narrow-screen horizontal overflow: the settings page measured 10px over the 305px mobile content viewport at 320px; calendar measured 1px over. Identify and verify each cause rather than hiding overflow globally.
- Review long card text, control sizes, and all dialogs at 320px and 375px in RTL and LTR. Confirm task-action buttons remain equal-sized and dialogs remain centered and content-sized. At 320px, dashboard task actions remain visible but have unequal heights (44–56px) and the Postpone label wraps; calendar status-chip labels are clipped in English.
- Verify keyboard focus, Escape/outside-click/explicit close behavior, and screen-reader announcements across dialogs; the shared centering test does not establish every dialog's interaction behavior.

### Date range and form reliability

- Test care-plan date-range selection in the real browser: select start and end in one open picker, close after the intended action, reopen, outside-click, and use keyboard controls. Confirm there is no event-triggered reopen or forced second open.
- Test plant, inventory, care-plan, login, registration, and recovery forms for empty/invalid values, inline localized errors, first-error focus, retained input, loading state, duplicate-submit prevention, and clear success feedback.
- Verify a task rejection and postponement dialog submits and persists the expected reason/date on the local path and on the authenticated server path.

### Catalog integrity and resilience

- Check the Aloe vera scientific-source record. Correct the reference to a source about the matching species or remove the source link until verified.
- Add loading, error, and retry behavior for plant/fertilizer/growing-medium catalog chunk or API failure; test recovery after retry.
- Confirm resource-center descriptions and catalog-to-inventory actions are localized, and that user-owned records remain unchanged by catalog updates.

## P3 — Product backlog

- Design the future sync review/reset flow: decide whether previews show record counts or details, define reset/replacement scope, and specify confirmation and recovery behavior.

- Add plant locations and manual light, temperature, humidity, pot, drainage, and growing-medium observations. Keep the data model extensible for future sensors; sensor integration is out of scope for this phase.
- Add care-operation history and measured watering amounts; preserve completed history through schedule edits.
- Add plant health, pest, and disease records with safe image validation.
- Add multiple greenhouse zones and previewable/cancellable group actions.
- Add expiry and low-stock alerts for fertilizer, treatment, and growing-medium inventory.
- Add growth/care reports and filtered export.
- Implement encrypted local export/import with integrity checks and preview; define server backup encryption, retention, and restore verification before production.
- Complete production CSP checks, dependency audits, supported database migration checks, and a deployment/restore runbook.

## Exit rule

Remove a P1/P2 item only after its acceptance criteria have a concrete automated or browser result recorded in `work-log.md`. If verification cannot be performed because an account or external service is unavailable, keep the task open and record the exact limitation.
