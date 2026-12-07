# Work Log

This log records completed work and verification evidence. Open findings remain in `todo.md`; historical results do not establish current behavior unless reverified.

## Historical milestones

### 2026-11-14 — Product baseline and initial audit

- Established the Laravel/Docker runtime, local-first workspace model, account/session boundary, and initial product specification.
- Added the core plant and fertilizer records, care rules/tasks, calendar, dashboard, onboarding, CSV flow, and initial localization/navigation.
- Recorded foundational offline storage and synchronization decisions, including outbox identity, idempotency, encryption, and tombstones.
- Recorded the first responsive, validation, date-picker, and catalog-quality findings in the task plan.

### 2026-11-14 to 2026-11-18 — Care schedules and task/calendar behavior

- Added seasonal care schedules and dedicated local/online plant care pages.
- Investigated date-picker range behavior and task deep links; later reports noted that the range picker still requires a final live-browser interaction check.
- Improved dashboard/calendar task cards, status indicators, date navigation, and task action behavior.
- Added feature/client regression coverage for task generation, recurring identity, task actions, schedule validation, and dashboard/calendar consistency.

### 2026-11-23 to 2026-11-24 — Resource center and inventory

- Added the resource center and growing-medium catalog alongside fertilizer and plant references.
- Added growing-medium inventory support and a growing-medium replacement task type.
- Added local catalog-to-inventory actions, stock depletion/restoration, and logical deletion for local inventory records.
- Improved centered task dialogs, aligned task action controls, and adjusted the schedule horizon to default to 365 days with a 1095-day maximum.
- Prior work-log entries recorded successful client tests, focused PHP tests, build, and browser checks for these changes. The date-range interaction was explicitly left unverified after a later browser record stopped loading.

### 2026-11-23 — Visual audit fixes

- Applied the SQLite catalog migration, orphan task/rule tombstones, task identity links, translated navigation/statuses, localized login validation, and dashboard/calendar regressions.
- Previous verification covered core browser routes and widths 320, 768, 1024, and 1440. Authenticated browser verification remained unavailable without a test account.

## 2026-11-24 — Documentation, settings, tests, and mobile audit

### Goal

Review the project documentation and task state, run the available software tests, exercise settings in all supported states, and inspect core user flows and mobile layouts in the Codex in-app browser. Rewrite maintained documentation and tasks in English, remove completed work from the active list, and add newly verified findings.

### Documentation changes

- Added the missing `tasks/README.md` workflow guide.
- Rewrote the product brief, architecture decisions, offline/sync decisions, UI/UX contract, runtime guide, product specification, delivery plan, active todo list, archive summary, README, and work log in English.
- Renamed the five Persian-suffixed documents under `doc/` to descriptive English filenames and updated links.
- Kept `AGENTS.md` and `CLAUDE.md` because their maintained content was already in English.
- Changed documentation files: `README.md`; `doc/0-product-and-agent-brief.md`, `doc/1-architecture-decisions.md`, `doc/2-offline-online-sync-decisions.md`, `doc/3-ui-ux-quality-contract.md`, `doc/4-development-runtime.md`; `tasks/README.md`, `tasks/plan.md`, `tasks/spec.md`, `tasks/todo.md`, `tasks/archive/2026-11-14-completed-baseline.md`, and `tasks/work-log.md`.
- Removed completed checklist entries and stale conflicting status from `tasks/todo.md`. The remaining list contains only open work and future backlog.

### Automated verification

- Docker services: app, node, MySQL, and Mailpit were running; the app container reported PHP 8.4.27.
- `docker compose exec -T app php artisan test --compact` — passed: 109 tests, 578 assertions.
- `docker compose exec -T node npm run test:client` — passed: 65 tests.
- `docker compose exec -T node npm run build` — passed: Vite production build completed successfully.
- Host PHP reports 7.4.33; all application tests/builds were run in the supported containers.
- Validated internal Markdown links across 14 maintained files; all resolve. Scanned maintained documentation for Persian/Arabic script and confirmed the active todo has no completed checklist entries.

### Settings exercise in the Codex browser

- Saved and revisited all five locales (`fa`, `en`, `ar`, `de`, `fr`); verified localized heading, navigation, and matching `lang`/direction after save.
- Saved each calendar (`solar_hijri`, `lunar_hijri`, `gregorian`) and verified the selected value after return.
- Saved `UTC` and `Asia/Tehran`; both values persisted.
- Saved valid horizon boundaries 1 and 1095, then confirmed 0 and 1096 fail native range validity (`min=1`, `max=1095`).
- Saved the care-plan warning off and on; both states persisted.
- Used restore-defaults for seasons, verified the new assignment, then restored the original custom month assignment.
- Restored the browser's original settings: locale English, Gregorian calendar, `Asia/Tehran`, 365 days, warning enabled, and the original custom warm months (1, 2, 3, 4, 6, 9). Revisited the settings route and verified the values again.
- A fresh initial settings load had Persian server-rendered copy and `html lang="fa"` while the guest LocalStore selector already showed English. This initial hydration mismatch remains open even though save-and-return worked during the final verification.

### Browser and mobile findings

- Reviewed settings, local plant care, calendar, and dashboard pages in the Codex browser. No task, plant, inventory, or account record was changed.
- The local plant care page showed watering and fertilizing plans. The calendar showed 10 occurrences for 2026-11-24. The dashboard displayed 10 task cards (9 actionable and one rejected) but its summary said “4 open tasks.” This is a verified count inconsistency and remains open.
- English settings and plant-care pages still displayed Persian application-owned descriptions. Translation-key tests did not catch these visible strings.
- Tested dashboard, calendar, plants, inventory, and settings at 320, 375, 768, 1024, and 1440px. At 320px, settings overflowed its 305px content viewport by 10px and calendar by 1px. The English mobile navigation labels “Greenhouse” and “Inventory” nearly touched within their narrow slots. At the other tested widths, no horizontal overflow was measured on those five routes.
- Captured a 320px settings screenshot in the in-app browser. Settings controls stack cleanly; the bottom navigation is present, but its English labels need spacing/wrapping work.
- The browser tab reported no console errors during the final settings review. CSV import/export controls were not exercised because import mutates workspace data.

### Limitations and next steps

- No authenticated account credentials were available. Login, recovery email delivery, consented merge/reset, account settings, second-device sync, and authenticated task actions were not tested end to end.
- Add the verified localization/hydration, task-count, and mobile layout findings to `todo.md`; keep authenticated verification and date-range picker interaction open until concrete browser evidence is available.
- No application source code was changed in this audit. Build output is generated and ignored by the repository.

## [2026-12-05] [Infrastructure] — Docker runtime check

### Goal

Start the development environment and verify service availability.

### Results

- `docker compose up -d` — passed; `app`, `node`, `mysql`, and `mailpit` services were running.
- `docker compose ps` — MySQL and Mailpit were healthy; the remaining services were running.
- `http://localhost:18080/dashboard` — returned `200`.
- `http://localhost:8025` — returned `200`.
- No application source changed during this infrastructure check.

## [2026-12-05] [P1 Localization] — Curated growing media display

### Goal

Translate static growing-media catalog copy in list and detail views while preserving the original catalog payload used when a user adds an item to inventory.

### Changed files

- `resources/lang/fa.json`, `resources/lang/en.json`, `resources/lang/ar.json`, `resources/lang/de.json`, `resources/lang/fr.json` — added localized names, composition, type, pH, drainage, and detail copy for the three seeded growing-media records.
- `resources/views/catalog-soils.blade.php`, `resources/views/catalog-soil-show.blade.php` — translate display-only values through Laravel's exact-key translation lookup; keep action data attributes in the source language.
- `tests/js/local-storage.test.js` — verify all locale entries and both view rendering paths.
- `tests/Feature/InventoryTest.php` — verify English list/detail output and preservation of the original action payload.

### Verification

- Focused client regression — passed.
- `docker compose exec -T node npm run test:client` — passed, 70 tests.
- Focused Laravel feature test `growing_media_catalog_localizes_curated_copy_without_changing_saved_data` — passed, 7 assertions.
- `docker compose exec -T app php artisan test` — passed, 111 tests and 588 assertions.
- `docker compose exec -T node npm run build` — passed.
- Codex in-app browser: English growing-media list and detail pages showed translated content; Arabic showed translated content with `html lang="ar"`, `dir="rtl"`, and a stable RTL layout. The existing inventory records remained in their prior state and were not modified.
- Restored the browser preference to English after the Arabic visual review.

### Risks and next steps

- This closes only the growing-media catalog subtask. Fertilizer and plant catalog copy, including dynamically loaded catalog entries, still needs a complete locale audit; therefore the parent localization item remains open in `tasks/todo.md`.
- The visual review for this subtask was performed at the browser's current desktop viewport. Mobile widths and all other routes remain part of the open responsive and localization audits.

## [2026-12-06] [P1 Localization] — Plant and fertilizer catalog rendering audit

### Goal

Continue the five-locale audit of curated plant and fertilizer pages, keeping catalog payloads unchanged when translating display text.

### Changed files

- `resources/views/catalog-plant-items.blade.php`, `resources/views/catalog-plant-show.blade.php` — added exact-key translation lookups for the visible plant name and curated detail fields; action attributes and scientific names remain source data.
- `resources/views/catalog-fertilizer-items.blade.php`, `resources/views/catalog-fertilizer-show.blade.php` — added display-only translation lookups for composition and curated details; action attributes and product names remain source data.
- `resources/lang/fa.json`, `resources/lang/en.json`, `resources/lang/ar.json`, `resources/lang/de.json`, `resources/lang/fr.json` — added localized names for eight seeded plant species.
- `tests/js/local-storage.test.js` — checks display-only translation hooks, preserved action payloads, and translations for the eight named species.

### Verification

- Focused client regression `curated plant and fertilizer catalog values use display-only translation lookup` — passed.
- `docker compose exec -T node npm run test:client` — passed, 71 tests.
- `docker compose exec -T app php artisan test` — passed, 111 tests and 588 assertions.
- `docker compose exec -T node npm run build` — passed.
- Codex in-app browser, English plant catalog: verified the eight translated names are displayed and scientific names remain unchanged. The screenshot and accessibility tree also exposed untranslated Persian names and a generic Persian catalog note on other seeded entries.

### Status and next steps

- The localization acceptance criteria are not met. Catalogs contain additional seeded plant names and detail text without locale entries, and fertilizer catalog copy still needs mappings. Keep the P1 localization item open in `tasks/todo.md`; do not remove it.
- Continue enumerating seeded reference content, add translations for all app-owned fields in all five locales, then verify plant, fertilizer, and growing-media lists/details in RTL and LTR before considering closure.
- The browser check was at desktop width only. Mobile and remaining locale visual checks are still required.

## [2026-12-06] [P1 Localization] — Seeded care profiles and shared catalog copy

### Goal

Translate recurring seeded plant and fertilizer copy and verify that catalog detail views translate display fields without changing the saved source data.

### Changed files

- `resources/views/catalog-plant-items.blade.php`, `resources/views/catalog-plant-show.blade.php` — translate the unknown-scientific-name placeholder while leaving actual scientific names unchanged.
- `resources/lang/fa.json`, `resources/lang/en.json`, `resources/lang/ar.json`, `resources/lang/de.json`, `resources/lang/fr.json` — added translations for the generic seeded-plant placeholder, shared fertilizer guidance, and the complete Aglaonema care profile.
- `tests/Feature/InventoryTest.php` — added regressions for shared seeded copy and the Aglaonema detail page.
- `tests/js/local-storage.test.js` — expanded five-locale checks for seeded names and shared plant/fertilizer copy.

### Verification

- Focused client locale-coverage regression — passed.
- Focused Laravel tests `generic_seeded_plant_and_fertilizer_copy_is_localized` and `curated_plant_care_profile_is_localized_in_its_detail_view` — passed.
- `docker compose exec -T node npm run test:client` — passed, 71 tests.
- `docker compose exec -T app php artisan test` — passed, 113 tests and 597 assertions.
- `docker compose exec -T node npm run build` — passed.
- Codex in-app browser: visually reviewed the Aglaonema detail page in English; all care copy was translated and the scientific name remained unchanged. Restored the browser's locale to Persian after the review.

### Status and next steps

- The parent localization task remains open. More than one hundred seeded plant common names and several plant-specific profiles have not yet been translated across all locales; fertilizer product names are treated as labels, while descriptions and guidance remain subject to the locale audit.
- Complete the remaining seeded plant names and detail profiles, audit all five locales and both directions, then perform mobile visual checks before removing the P1 localization item from `tasks/todo.md`.

## [2026-12-06] [P1 Localization] — Seeded plant-name coverage audit

### Goal

Enumerate the active seeded plant names and add an automated guard so untranslated catalog names cannot be mistaken for completed localization.

### Changed files

- `tests/js/local-storage.test.js` — checks every plant name in the active catalog seed migration against `en`, `ar`, `de`, and `fr` display dictionaries.

### Verification

- `docker compose exec -T node npm run test:client -- --test-name-pattern='curated plant and fertilizer catalog values'` — failed as expected: 70 tests passed and the catalog coverage test failed on the missing English translation for `آلوئه‌ورا`.
- Seed migration audit — 105 active seeded plant names; 103 currently lack a non-Persian entry in each of the four non-Persian locale dictionaries.
- Browser visual test was not performed in this pass; the in-app browser tab could not be claimed by the UI automation API.

### Status and next steps

- Localization remains open. Translate the remaining seeded names and app-owned plant care descriptions in all four non-Persian locales; rerun the full client suite and inspect RTL/LTR catalog list and detail pages in the in-app browser before closing the task.

## [2026-12-06] [P1 Localization] — Translate seeded plant names

### Goal

Localize all 105 seeded plant common names for English, Arabic, German, and French while preserving the Persian seed data and scientific names.

### Changed files

- `resources/lang/en.json`, `resources/lang/ar.json`, `resources/lang/de.json`, `resources/lang/fr.json` — added localized display names for all seeded plants.
- `tests/js/local-storage.test.js` — checks every common name in the active plant seed list across the four non-Persian locales.

### Verification

- `docker compose exec -T node npm run test:client` — passed, 71 tests.
- `docker compose exec -T app php artisan test` — passed, 113 tests and 597 assertions.
- `docker compose exec -T node npm run build` — passed.
- Codex in-app browser: checked English `/library/plants`; names and app-owned placeholder copy rendered in English, scientific names stayed unchanged, and the two-column desktop layout remained intact. Restored the browser preference to Persian and Gregorian after checking, then visually confirmed the Persian catalog page. The settings form retained Asia/Tehran, 365 days, the warning state, and the observed month assignments.

### Status and risks

- All 105 seeded plant names now have non-Persian mappings. The localization P1 remains open: the broader application-owned copy and all catalog details still need a full audit, plus visual checks across Arabic, German, French, and mobile widths.
- A few seed labels have uncertain vernacular equivalents (for example `آرلین`, `وارونیا`, and `نخل کاتالو`). Verify these names against the catalog's intended species before release; their scientific-source placeholder remains visible when no scientific name is known.

## [2026-12-06] [P1 Localization] — Shared seeded plant-care profiles

### Goal

Translate all application-owned copy used by the shared dry, tropical, and outdoor plant-care profiles, and verify that the detail page renders localized copy while keeping scientific names unchanged.

### Changed files

- `resources/lang/en.json`, `resources/lang/ar.json`, `resources/lang/de.json`, `resources/lang/fr.json` — added translations for all distinct seeded profile notes, light, humidity, growing-medium, fertilizer, and safety strings.
- `tests/js/local-storage.test.js` — checks every profile phrase in the active profile migration against each non-Persian locale.

### Verification

- `docker compose exec -T node npm run test:client` — passed, 71 tests.
- `docker compose exec -T app php artisan test --filter=curated_plant_care_profile_is_localized_in_its_detail_view` — passed, 1 test and 4 assertions.
- Codex in-app browser: visually reviewed the English Aloe vera detail page. Notes, all care fields, headings, and actions rendered in English; scientific name remained unchanged. Restored the browser to Persian and Gregorian and confirmed timezone `Asia/Tehran`, 365-day horizon, warning enabled, and the prior season assignments.
- Persian resource-center page was visually checked after restoring the locale.

### Status and risks

- Shared seeded profile copy is now covered, but the P1 localization task remains open for seeded fertilizer and growing-medium details, other app-owned copy, and Arabic/German/French visual review. Some plant common-name translations also need species-level validation against authoritative catalog identities before release.

## [2026-12-06] [P1 Localization] — Fertilizer labels and catalog details

### Goal

Translate all seeded fertilizer label suffixes and visible fertilizer/growing-medium detail copy; preserve original values in local-action payloads. Use “growing medium” terminology in translated copy and replace remaining Persian catalog uses of `خاک` with `بستر کشت`.

### Changed files

- `resources/views/catalog-fertilizer-items.blade.php`, `resources/views/catalog-fertilizer-show.blade.php` — localize the generic fertilizer category and seeded label suffix in headings; raw names remain in action data attributes.
- `resources/lang/fa.json`, `resources/lang/en.json`, `resources/lang/ar.json`, `resources/lang/de.json`, `resources/lang/fr.json` — translated 57 seeded fertilizer suffixes, fertilizer guidance, and Persian growing-medium terminology overrides.
- `tests/js/local-storage.test.js` — checks seeded plant names, fertilizer labels, fertilizer guidance, growing-medium content, and Persian terminology against active seed/migration data.
- `tests/Feature/InventoryTest.php` — verifies localized fertilizer headings on list and detail pages.

### Verification

- Focused client catalog-coverage test — passed.
- `docker compose exec -T node npm run test:client` — passed, 71 tests.
- Focused Laravel catalog and care-copy checks — passed, 3 tests and 20 assertions.
- Full Laravel suite after aligning one English care phrase — passed, 113 tests and 602 assertions.
- `docker compose exec -T node npm run build` — passed.
- Codex in-app browser, English: visually checked the fertilizer list, fertilizer detail, and growing-media list. Catalog labels/content were English, NPK identifiers were preserved, and the 2-column card layout was readable at the review viewport.
- Codex in-app browser, Persian: visually checked the fertilizer list and confirmed the RTL layout, Persian copy, and “بسترهای کشت” navigation. Restored locale `fa`, Gregorian calendar, timezone `Asia/Tehran`, horizon 365, warning enabled, and observed season settings.

### Status and risks

- The P1 localization task remains open. Browser visual reviews are still needed in Arabic, German, and French, including growing-medium and fertilizer detail pages; mobile widths and the broader application copy audit also remain.
- Several fertilizer names are category labels rather than verified commercial product names; confirm the intended terminology with domain review before release. NPK grade identifiers intentionally remain unchanged.

## [2026-12-06] [P1 Localization] — Individual curated plant profiles

### Goal

Translate all copy in the eight individually curated plant profiles, beyond the shared profile templates, and verify that the localized care page preserves the scientific name and actionable controls.

### Changed files

- `resources/lang/en.json`, `resources/lang/ar.json`, `resources/lang/de.json`, `resources/lang/fr.json` — translated the 38 unique notes, light, humidity, growing-medium, fertilizer, and safety strings in the curated plant seed data; added the remaining shared humidity phrase.
- `tests/js/local-storage.test.js` — checks curated plant-specific profile values from the active seed migration in all non-Persian locales.
- `tests/Feature/InventoryTest.php` — added an English Pothos detail-page regression for notes, growing-medium guidance, and safety copy.

### Verification

- `docker compose exec -T node npm run test:client` — passed, 71 tests.
- `docker compose exec -T app php artisan test` — passed, 114 tests and 606 assertions.
- Focused Pothos detail-page test — passed, 1 test and 4 assertions.
- Codex in-app browser: visually reviewed the English Pothos detail page; care notes, labels, actions, and source link were in English, with `Epipremnum aureum` unchanged. Restored locale to Persian and calendar to Gregorian; confirmed timezone `Asia/Tehran`, horizon 365, warning enabled, and returned the review tab to `/library/plants`.

### Status and risks

- The P1 localization task remains open for other application-owned strings and visual verification in Arabic, German, and French at desktop and mobile widths. Species names and source/reference accuracy still need a separate domain audit.

## [2026-12-06] [P1 Localization] — Client mutation feedback and locale visuals

### Goal

Continue the application-owned copy audit by translating interactive client-side validation, edit/delete confirmations, save feedback, and accessible image/button labels that still used Persian literals outside Persian mode. Visually review representative catalog/detail routes in Arabic, German, and French.

### Changed files

- `resources/js/client-messages.js` — added client mutation feedback and local-record fallback copy for all five supported locales.
- `resources/js/app.js`, `resources/js/task-status.js` — use locale-specific feedback for image validation, plant/fertilizer editing and deletion, care-plan changes, local-save failures, local-storage state, and accessible labels; resolve task status labels from the active locale.
- `tests/js/local-storage.test.js` — assert client mutation messages exist in all locales and task-status labels resolve correctly in all five languages.

### Verification

- Focused client localization test — passed for `fa`, `en`, `ar`, `de`, and `fr`.
- `docker compose exec -T node npm run test:client` — passed, 73 tests.
- `docker compose exec -T app php artisan test --compact` — passed, 114 tests and 606 assertions.
- `docker compose exec -T node npm run build` — passed.
- Codex in-app browser, German: visually reviewed the golden pothos care detail and growing-medium catalog. Navigation, content, care guidance, actions, and terminology rendered in German; the scientific name remained unchanged.
- Codex in-app browser, Arabic: visually reviewed the golden pothos detail. Arabic RTL layout and care content were coherent; scientific name remained unchanged.
- Codex in-app browser, French: visually reviewed the golden pothos detail. Page copy and care guidance rendered in French; scientific name remained unchanged.
- Restored and verified guest settings: Persian, Gregorian calendar, `Asia/Tehran`, 365-day horizon, care-plan warning enabled, and the previous warm/cold month assignments. Returned the review tab to `/library/plants`.

### Status and risks

- The localization P1 remains open: this pass covers a subset of client-generated feedback and representative visual routes, not every application-owned string or every route/state in five locales. Mobile visual review and broad raw-string auditing are still required. Species/reference accuracy also remains a separate domain review item.

## [2026-12-06] [P1 Localization] — Blade translation fallback guard

### Goal

Strengthen the localization regression gate so a present-but-untranslated JSON value cannot silently pass as complete view coverage.

### Changed files

- `tests/js/local-storage.test.js` — the literal Blade translation-key audit now checks both key presence and translated values in all non-Persian JSON locales. It allows unchanged internationally shared `pH` and the Arabic cognate `حذف`.

### Verification

- Focused Blade translation coverage test — passed for all five locales.
- `docker compose exec -T node npm run test:client` — passed, 73 tests.
- Codex in-app browser, Persian `/library/plants`: visually reviewed the resource list after restoring prior browser settings; RTL navigation and card layout rendered as expected.

### Status and risks

- The P1 remains open. This guard covers literal JSON translations called from Blade, but does not yet validate PHP translation groups, runtime-generated content, every view state, or mobile widths. A few catalog placeholder descriptions also wrap densely and remain part of the responsive text review.

## [2026-12-06] [P1 Localization] — Namespaced Blade translation coverage

### Goal

Add automated coverage for PHP translation groups referenced through namespaced Blade keys, complementing the JSON-key fallback guard.

### Changed files

- `tests/Feature/AuthAndCrudTest.php` — scans Blade views for literal namespaced translation calls and verifies each key resolves to a string in all five locales.

### Verification

- Focused Laravel translation test — passed, 1 test and 1,170 assertions across five locales.
- `docker compose exec -T app php artisan test --compact` — passed, 115 tests and 1,776 assertions.
- `docker compose exec -T node npm run test:client` — passed, 73 tests.
- Codex in-app browser, Persian `/library/plants`: confirmed the existing RTL resource list still renders after the localization audit; the longer unverified-species descriptions remain visually dense on some cards.

### Status and risks

- No missing namespaced PHP translation was found. The P1 is still open for runtime-generated messages, locale hydration across every route, and visual review at mobile widths. The density of some catalog placeholder copy remains a responsive review item.

## [2026-12-06] [P1 Localization] — Client runtime and consent copy

### Goal

Remove duplicate sync/inventory message dictionaries and Persian fallback literals from the client runtime. Centralize the authenticated sync-consent dialog copy and verify both message sets in all five locales.

### Changed files

- `resources/js/client-messages.js` — centralized five-locale sync state, inventory, and sync-consent dialog copy alongside the existing client mutation messages.
- `resources/js/app.js` — consume the centralized runtime and consent messages; remove embedded locale tables and Persian fallback copy from sync, queue, inventory, and consent paths.
- `tests/js/local-storage.test.js` — verify message completeness and non-Persian fallback behavior for runtime sync/inventory messages and consent-dialog copy.

### Verification

- Focused runtime-message test — passed for all five locales.
- Focused sync-consent copy test — passed for all five locales.
- `docker compose exec -T node npm run test:client` — passed, 75 tests.
- `docker compose exec -T node npm run build` — passed.
- Codex in-app browser, Persian `/library/plants`: visually reviewed the newly built app shell and catalog page; current Persian RTL layout remained intact. The visual pass did not exercise authenticated sync consent because this workspace has no disposable authenticated test account.

### Status and risks

- The P1 remains open for all-route runtime copy/state coverage, first-load and return-navigation locale hydration, and responsive browser checks. Authenticated sync-consent interaction still requires a dedicated test account. Existing catalog placeholder descriptions remain dense on some cards.

## [2026-12-06] [P1 Localization] — Locale persistence and settings mobile layout

### Goal

Close the remaining localization and settings consistency task by verifying locale persistence across supported languages and fixing the reported 320px settings overflow.

### Changed files

- `resources/views/settings/edit.blade.php` — show season tiles in two columns on narrow screens and three columns at the small breakpoint; remove inline tile layout styles so responsive styles apply consistently.
- `resources/css/app.css` — allow season tile content to wrap on screens up to 375px without splitting month names.
- `tests/js/local-storage.test.js` — add a regression check for the narrow-screen tile layout and natural month-name wrapping.
- `tasks/todo.md` — remove the completed localization and settings consistency task after verification.
- `tasks/work-log.md` — record the goal, changes, evidence, and remaining independent work.

### Verification

- Focused test-first check — failed before the layout fix because the settings used a three-column grid with no narrow-screen wrap; passed after the fix.
- `docker compose exec -T node node --test --test-name-pattern="season settings tiles reflow" tests/js/local-storage.test.js` — passed.
- `docker compose exec -T node npm run test:client` — passed, 76 tests.
- `docker compose exec -T app php artisan test --compact` — passed, 115 tests and 1,776 assertions.
- `docker compose exec -T node npm run build` — passed.
- Codex in-app browser, settings — saved each locale (`fa`, `en`, `ar`, `de`, `fr`), reloaded settings, and navigated to the dashboard. The selected locale, `html lang`, `dir`, and translated dashboard heading agreed in each locale. Horizon stayed at 365 days and timezone stayed `Asia/Tehran`.
- Codex in-app browser, resource library — checked localized headings and catalog descriptions in Arabic, German, French, and Persian; all matched the selected locale.
- Codex in-app browser, 320px — English LTR and Persian RTL settings both had `scrollWidth === clientWidth === 320`, two season columns, and wrapped tile contents. Visual review confirmed month names remained intact.
- Restored guest settings to Persian, Gregorian calendar, `Asia/Tehran`, 365-day horizon, warning enabled, and warm months `[1, 2, 3, 4, 6, 9]`. Restored the browser tab to `/library/plants` and its normal 714px viewport.

### Status and risks

- Localization and settings consistency is complete for the verified guest settings, dashboard, and resource-library paths. The separate P1 tasks for dashboard/calendar task consistency and authenticated synchronization remain open; broader mobile review of all routes remains under P2.

## [2026-12-06] [P1 Task consistency] — Dashboard, calendar, and timezone alignment

### Goal

Close the dashboard/calendar task-consistency task by reconciling occurrence counts and identities for authenticated and guest workspaces, preserving exact task navigation, and correcting guest dashboard date selection at timezone boundaries.

### Changed files

- `resources/js/local-app.js` — resolve a guest dashboard's current date from the saved workspace timezone; explicit ISO date deep links remain authoritative, and the server-rendered date is only a fallback if timezone formatting fails.
- `tests/js/local-storage.test.js` — cover guest-local record hydration producing the same dashboard/calendar occurrence set and summary, exact occurrence selection, and workspace-local date boundaries across Tehran and Los Angeles.
- `tests/Feature/AuthAndCrudTest.php` — align locale assertions with the current dashboard heading translations (`total_tasks_today`) rather than the older “today tasks” copy.
- `tasks/todo.md` — remove the completed dashboard/calendar task after integration and client regressions passed.
- `tasks/work-log.md` — record verification and the browser limitation.

### Verification

- Test-first timezone regression — failed before `localDashboardDate` was exported; passed after applying the workspace timezone before the server default.
- `docker compose exec -T node node --test --test-name-pattern="guest dashboard and calendar|hydrated guest records|calendar cursor date|local dashboard keeps" tests/js/local-storage.test.js` — passed, 4 tests.
- `docker compose exec -T app php artisan test --compact --filter='dashboard_and_calendar_use_the_same_tasks_for_a_day|calendar_task_link|calendar_date_only_boundaries'` — passed, 4 tests and 22 assertions.
- `docker compose exec -T node npm run test:client` — passed, 80 tests.
- `docker compose exec -T app php artisan test --compact` — passed, 117 tests and 1,780 assertions.
- `docker compose exec -T node npm run build` — passed.
- The full Laravel suite was rerun without a simultaneous build after diagnosing an initial intermittent guest-page 500 during concurrent asset generation. It passed. The locale assertion failure was a stale expected heading and now checks the current translated heading across all five locales.

### Status and risks

- Automated integration and client regressions confirm dashboard card IDs, summary counts, and calendar event IDs agree for the same date; direct task links preserve exact occurrence identity and selected date; timezone/calendar boundary coverage passes.
- Codex in-app browser visual review could not run because local browser use is disabled in Work settings. No browser UI or user data was changed in this turn. The task's integration acceptance is covered by automated feature/client tests.
- Authenticated synchronization and broader visual/mobile review remain separate open tasks.

## [2026-12-06] [P1 Task consistency] — Reopened pending visual verification

### Goal

Restore the dashboard/calendar task-consistency item after the user clarified that no task should be removed before its visual test has been completed.

### Changed files

- `tasks/todo.md` — restored the task and made visual verification in RTL, LTR, and a relevant mobile width an explicit closure requirement.
- `tasks/work-log.md` — recorded the reopened status and the current browser access limitation.

### Verification status

- Existing automated results remain recorded above: 80 client tests, 117 Laravel tests (1,780 assertions), and the production build passed.
- Attempted to inspect the current Codex in-app browser, which was open at `/dashboard`. Browser enumeration returned `Local browser use is disabled in Work settings`; no page was read or changed and no screenshot was captured.

### Status and risks

- The task remains open. Do not remove it until visual evidence confirms dashboard and calendar parity, exact task occurrence navigation, and responsive behavior.
- To continue, local browser use must be enabled in Work settings. Authenticated-only states may still require a dedicated test account.

## [2026-12-06] [P1 Task consistency] — Guest dashboard and calendar visual check

### Goal

Visually compare the guest dashboard and calendar for the same canonical date, follow a calendar event to its exact occurrence, and check the destination actions.

### Changed files

- `tasks/todo.md` — recorded the visual count discrepancy and the remaining mobile-width check; the P1 task stays open.
- `tasks/work-log.md` — recorded this browser verification.
- No application source files changed.

### Verification

- Codex in-app browser, `http://localhost:18080/dashboard` and `/calendar`, guest Persian RTL, 2026-12-06, 714×668 CSS-pixel viewport: dashboard rendered 10 active task cards while its summary displayed “0 کار”; the calendar listed 10 active events on Sunday, December 6, 2026. This is a visible count mismatch.
- Repeated the comparison in English LTR after temporarily changing the language in settings: dashboard again rendered 10 active cards with “0 tasks”, and the calendar listed 10 events for December 6. The English calendar screenshot showed the same date and event set.
- Clicked the first calendar event. The destination URL preserved `client_uuid=5947b182-aafe-432c-9969-24ec0398c095:2026-12-06` and `date=2026-12-06`; the dashboard showed the matching Arlin watering occurrence as its only card.
- Confirmed Done, Reject, and Postpone were visible on the destination card. Opened Postpone, verified its date, note field, Save and Cancel controls, then cancelled without saving.
- Mobile-width visual review was not possible: the available in-app browser control did not expose a viewport resize option, and the page remained 714 CSS pixels wide. No automated test commands were run for this visual-only check.
- Restored the saved guest locale to Persian and returned the browser to `/dashboard`. Confirmed `html lang="fa"`, `dir="rtl"`, calendar Gregorian, timezone `Asia/Tehran`, horizon 365, warning enabled, and the existing warm-month selections remained unchanged.

### Status and risks

- Exact occurrence navigation and destination action availability passed for the observed guest record.
- Dashboard summary count parity failed visibly (0 in the dashboard summary versus 10 cards and 10 calendar events). Resolve and re-run the comparison before closing the P1 item.
- RTL/LTR checks were at the available 714px viewport; mobile and authenticated workspace comparisons remain unverified.
- Browser screenshots were captured during the session for the Persian dashboard/calendar and English calendar/destination views. No standalone image file was saved.

## [2026-12-06] [P1 Task consistency] — Closed after refreshing stale Vite server

### Goal

Resolve the dashboard/calendar count mismatch recorded in the previous visual check, then verify the matching guest task set and exact occurrence navigation in RTL, LTR, and mobile layouts.

### Root cause and changes

- The workspace source already updates the dashboard summary and cards from the same hydrated event set. The running Vite server was serving an older in-memory copy of `resources/js/local-app.js` that updated a retired dashboard selector, so cards rendered while the count stayed at the server placeholder (`0`).
- Verified the Node container's mounted file contained the current summary logic while `http://localhost:15173/resources/js/local-app.js` still returned the old selector. Restarted only the Node/Vite container; its response then contained `localDashboardTaskSummary`, the current total selector, and the workspace-timezone date helper.
- No application source code changed. `tasks/todo.md` now removes the completed P1 task and retains the separately observed responsive issues under P2. `tasks/work-log.md` records this verification.
- Ran `docker compose exec -T app php artisan boost:install` as required by the repository setup instructions; Laravel Boost was already in Composer dependencies and the command made no application-source changes.

### Verification

- Focused client regressions — `docker compose exec -T node node --test --test-name-pattern="guest dashboard and calendar|hydrated guest records|calendar cursor date|local dashboard keeps" tests/js/local-storage.test.js` — passed, 4 tests.
- Focused Laravel regressions — `docker compose exec -T app php artisan test --compact --filter='dashboard_and_calendar_use_the_same_tasks_for_a_day|calendar_task_link|calendar_date_only_boundaries'` — passed, 4 tests and 22 assertions.
- Full client suite — `docker compose exec -T node npm run test:client` — passed, 80 tests.
- Full Laravel suite — `docker compose exec -T app php artisan test --compact` — passed, 117 tests and 1,780 assertions.
- Frontend production build — `docker compose exec -T node npm run build` — passed.
- Codex in-app browser, default 714×668 CSS-pixel viewport, guest Persian RTL: dashboard total was 10 with 10 cards; calendar showed 10 active events for 2026-12-06.
- Repeated the dashboard/calendar comparison in Persian RTL and English LTR at 320px and 375px. For 2026-12-06, both dashboard count/card totals and calendar event counts were 10. Document widths matched the available mobile content width in the inspected views.
- Clicked the first calendar event at 320px. The URL preserved the exact `client_uuid` occurrence and `date=2026-12-06`; the destination showed the matching single card and count of 1. Its Postpone form opened with the next-day date and Cancel control; cancelled without saving.
- At 320px LTR, the existing P2 issues were also visible: bottom-navigation labels “Greenhouse” and “Inventory” nearly touch, Postpone wraps, task-action controls have unequal heights, and calendar status-chip labels are clipped. These do not affect task identity or count parity and remain tracked under P2.
- Restored the browser to `/dashboard`, guest Persian RTL (`lang=fa`, `dir=rtl`), and reset the temporary viewport override to the original width. Calendar type, timezone, horizon, warning, warm months, and guest data were left unchanged.

### Status and risks

- Dashboard summary, rendered cards, and calendar events now agree for the selected date in the guest workspace. The exact occurrence identity, canonical due date, and destination action availability passed visually.
- The observed dashboard mismatch was caused by the stale Vite process; refreshing it restored the current workspace JavaScript without a source-code fix.
- The P1 task is complete. Responsive navigation, action sizing, and calendar legend readability remain separate P2 work. Authenticated workspace visual verification remains open under the account/synchronization task.
- Screenshots were captured in the Codex in-app browser during RTL/LTR desktop and mobile checks; no standalone image files were saved.

## [2026-12-07] [P1 Account sync] — Consent and local outbox verification

### Goal

Verify account setup, sync consent, local-first behavior, and whether an approved local merge reaches the authenticated server. Use synthetic data in a separate Edge profile so the original in-app guest workspace remains untouched.

### Changes

- `resources/js/local-db.worker.js` — when a mutation's outbox item omits `clientUpdatedAt`, use the timestamp already supplied by its saved record. Mutation producers currently provide that timestamp on the record but not on the outbox item; SQLite requires the outbox timestamp column.
- `tests/js/local-storage.test.js` — add a regression assertion for the worker timestamp fallback.
- `tasks/todo.md` — record the current browser failure and keep this P1 open.
- No account, password, or personal data was used. A synthetic test account and synthetic plants remain in the isolated Edge profile; no account deletion or permanent data removal was attempted.

### Verification

- Red check before the worker fix — `docker compose exec -T node node --test --test-name-pattern="SQLite worker derives outbox timestamps" tests/js/local-storage.test.js` — failed as expected because the worker did not derive the required timestamp.
- Focused client regression — same command after the fix — passed, 1 test.
- Full client suite — `docker compose exec -T node npm run test:client` — passed, 82 tests.
- Frontend build — `docker compose exec -T node npm run build` — passed.
- Restarted the Node/Vite service and reloaded the authenticated synthetic test account in Edge. The account consent dialog showed a defer choice and an explicit merge choice. Before and after deferring, the authenticated bootstrap contained no plants or other local records. After choosing merge, the bootstrap still contained no plants.
- Added synthetic plants after consent and reloaded. One earlier entry remained visible locally, but a later save displayed “ذخیرهٔ محلی گیاه انجام نشد؛ مقادیر فرم را بررسی کنید.” The server request log showed bootstrap GETs but no POST to `/api/v1/sync/plants`; a fresh bootstrap still returned an empty plant list. The visual check therefore failed the approved-sync acceptance criterion.
- The original in-app guest tab remained at `/dashboard`; its local workspace was not modified.

### Status, risks, and next steps

- The timestamp mismatch is fixed and covered, but it does not resolve the end-to-end browser failure. Do not claim authenticated sync works or remove this P1.
- Diagnose why the client save path reports failure and does not send its queued plant mutation after consent. Add a focused regression for the actual failing path, then repeat consent, merge, logout/login, account settings, and a second-device check. Verify recovery-email cases through Mailpit as the remaining account-flow work.
- The synthetic test account and local synthetic plants are retained in the Edge test profile. The server account snapshot remained empty at the final check.

## [2026-12-07] [P1 Account sync] — Fix browser fetch binding and verify approved merge

### Goal

Continue the authenticated sync check, identify the reason approved local mutations never reached the server, fix it, and verify the resulting merge in the browser without touching the original guest workspace.

### Root cause and changes

- `resources/js/local-sync.js` — the default `fetchImpl = fetch` captured the browser's `window.fetch` but later invoked it as a `LocalSyncCoordinator` method. Browsers reject that unbound receiver with `TypeError: Failed to execute 'fetch' on 'Window': Illegal invocation`; all default sync calls failed before reaching the network. Bind the default to `globalThis` while preserving injected fetch implementations for tests.
- `resources/js/app.js` — separate local persistence from network sync for new plants. Once the mutation is saved locally, the dialog closes and the item is rendered; a later sync failure now reports a sync retry instead of falsely saying local save failed.
- `tests/js/local-storage.test.js` — add a regression asserting the default fetch receiver, plus a source contract for the independent local-save and sync feedback paths.
- `resources/js/local-db.worker.js` — retains the previously added outbox timestamp fallback; the regression remains in place.
- `tasks/todo.md` — replace the earlier failed-sync note with the corrected result and the remaining account-flow checks.

### Verification

- Red regression before the fetch fix — `docker compose exec -T node node --test --test-name-pattern="default sync fetch is bound" tests/js/local-storage.test.js` — failed because `this` was the `LocalSyncCoordinator`, not the browser global. The browser log independently showed `TypeError: Failed to execute 'fetch' on 'Window': Illegal invocation`.
- Focused client regressions — `docker compose exec -T node node --test --test-name-pattern="default sync fetch is bound|plant local save success is kept separate|plant local save closes" tests/js/local-storage.test.js` — passed, 3 tests.
- Full client suite — `docker compose exec -T node npm run test:client` — passed, 84 tests.
- Frontend build — `docker compose exec -T node npm run build` — passed.
- Restarted Vite, loaded the authenticated synthetic account, and observed the previously queued synthetic plants sync. Server request logs showed `/api/v1/sync/plants` POSTs followed by `/api/v1/sync/pull`; the authenticated bootstrap returned the plant records.
- Browser visual check after reloading `/plants` showed 10 active synthetic plants rendered in the account workspace with no duplicates. The original in-app guest tab remained at `/dashboard` and was not modified.
- Visited `/settings` after sync. The account values remained Persian, Solar Hijri, `Asia/Tehran`, a 365-day horizon, warning enabled, and the saved warm/cold month selections.
- The synthetic account consent had been explicitly accepted in the preceding check. The earlier “Later” choice produced no server plant data before approval; the approved merge then uploaded the queued local records.

### Status, risks, and next steps

- The blocking browser sync defect is fixed and the approved local-to-account merge is now verified. Plant save feedback also distinguishes local persistence from a sync retry.
- Keep the P1 open: this turn did not verify logout/login, a genuinely separate browser/device, cancel/reset merge choices, or password-recovery scenarios through Mailpit. Do not claim those acceptance criteria are complete.
- The isolated Edge test account now contains 10 synthetic plants and remains signed in. No permanent deletion or password change was attempted.

## [2026-12-07] [P1 Account sync] — Continue acceptance review and visual check

### Goal

Continue the account/sync release task, review remaining acceptance criteria, and capture a fresh visual result without modifying the user's guest workspace.

### Findings

- Reviewed `tasks/README.md`, `tasks/plan.md`, `tasks/todo.md`, `tasks/spec.md`, and the account/sync implementation in `resources/js/app.js`, `resources/js/local-sync.js`, `resources/js/client-messages.js`, `AuthController`, and `SyncController`.
- The consent dialog offers only “Merge data” and “Later.” There is no preview of local/account record counts and no reset/replacement choice, although the active spec requires explaining both workspaces and an explicit merge/reset decision. No reset was attempted because its scope (local workspace, account workspace, or both) is not defined in the current UI.
- The isolated Edge test profile/account used for the previous authenticated check was not available in the current browser inventory. Therefore logout/login, a genuinely separate device, and Mailpit recovery were not re-run in this continuation.

### Verification

- Read-only visual check in a temporary in-app browser tab at `http://localhost:18080/dashboard`, RTL guest mode, 1128×668 screenshot. Dashboard, navigation, task cards, and task controls rendered; the view visibly clipped content at the right edge. No task action or account mutation was performed.
- Accessibility tree showed the dashboard's task cards and controls. This guest screenshot does not establish authenticated sync behavior.
- No automated tests or build were run because this continuation made no application behavior change.

### Status, risks, and next steps

- Kept the account/sync P1 open. Implement or explicitly define the preview/reset decision before claiming the consent acceptance criteria complete, then verify its data scope using a disposable account. Recreate an isolated authenticated profile to repeat logout/login, separate-device behavior, and Mailpit recovery scenarios.
- Added the right-edge clipping observed in the default-width RTL dashboard to P2 for measurement and correction.
- No application data or source code was changed; only `tasks/todo.md` and this work log were updated.

## [2026-12-07] [P1 Account sync] — Verify consent, fix deferred-sync privacy bug, and retest

### Goal

Create a synthetic account, continue authenticated account/sync verification, correct any reproducible issue, and perform a final visual check while keeping the original `localhost` guest workspace separate.

### Changes

- `vite.config.js` — allow the local Vite origin for `http://127.0.0.1:18080` as well as `http://localhost:18080`. Before this change, the isolated origin loaded the Blade page but not the JavaScript modules because the Vite CORS allow-list only contained `localhost`; the consent dialog and local app runtime never executed. Restarted the Node/Vite service.
- `resources/js/local-sync.js` — add `syncConsentDecision()` so only a persisted explicit grant returns the `sync` decision. A session-scoped defer now returns `defer`, never authorization.
- `resources/js/app.js` — sync only on the explicit `sync` decision. On defer, hydrate the local page without a sync coordinator so local records remain usable but no bootstrap, pull, or push occurs.
- `tests/js/local-storage.test.js` — add a regression covering prompt, defer, explicit grant, and the grant-plus-defer state.
- `tasks/todo.md` and this work log — record verified results and remaining blockers.

### Verification

- Test-first red — `docker compose exec -T node node --test --test-name-pattern="deferring sync never authorizes" tests/js/local-storage.test.js` — failed as expected because `syncConsentDecision` had not yet been exported.
- Focused regression after fix — same command — passed, 1 test.
- Full client suite — `docker compose exec -T node npm run test:client` — passed, 85 tests.
- Laravel password-reset feature tests — `docker compose exec -T app php artisan test --compact --filter='password_reset'` — passed, 2 tests and 13 assertions.
- Frontend build — `docker compose exec -T node npm run build` — passed (exit code 0).
- Browser account flow used the separate `127.0.0.1` origin. Registered and logged into a synthetic email account; its local workspace began empty. Saved English + Gregorian account settings and verified them after reload. Logged out and back in successfully.
- Before consent, local and account record counts were both zero. Selecting Later left them empty. Before the fix, a later login/page load synced `Sync QA Fern` despite the Later choice; the server bootstrap confirmed the plant had arrived. This is the reproduced privacy defect.
- After the fix, added `QA Orchid Local Only` while consent remained deferred. The device had two local plants and one queued mutation while the account still contained only the earlier synthetic plant. In a fresh tab, the consent dialog appeared. Selecting Merge sent the queued plant; the server then returned exactly the two synthetic plants and the local queue was empty. Reloading the plant list showed both once, with server-owned links.
- Final visual screenshot in the browser at `/plants` showed both account plants, navigation, search, and add-plant control without duplicates. The English page still contained a Persian plant-care warning; tracked under P2.
- Password recovery form showed the generic success status, but Mailpit remained empty after three requests to the synthetic address. A separate direct Laravel-to-Mailpit connectivity message arrived, proving local SMTP/Mailpit connectivity; the reset notification itself was not delivered. The CLI database view reported no user rows despite the authenticated browser session and server-rendered profile email, so the web/CLI persistence discrepancy remains unresolved. One synthetic connectivity-test email remains in Mailpit.

### Status, risks, and next steps

- Fixed and browser-verified the critical bug that treated “Later” as permission to sync on a later route/login. Explicit merge was verified to upload queued local data and leave no duplicate records.
- Keep P1 open: the consent UI has only Merge/Later, no workspace count preview or reset/replacement choice; no genuinely separate browser profile/device was available without touching unrelated personal browser pages; Mailpit reset-link delivery, expired/invalid token, rate limiting, and successful browser reset remain unverified. The current app has no reset control to test.
- A browser policy requires handoff before submitting a password change. No password was changed. The synthetic account remains signed in with two synthetic plants and English/Gregorian settings; the original `localhost` guest workspace was not modified.

## [2026-12-07] [Scope clarification] — Keep sync preview/reset out of the base release

### Decision

- The user clarified that record-level previews showing exactly what will be sent/received and reset/replacement choices were new ideas, not part of the agreed base scope. They may be considered for a future version.
- The base release remains focused on correct sync actions and accurate user-facing status. Keep explicit approval before data exchange; Later must defer synchronization, while Merge authorizes the existing two-way account/device sync.

### Documentation updated

- `tasks/spec.md` — replace the unagreed preview/reset requirement with the base Later/Merge consent contract.
- `tasks/plan.md` — remove preview/reset from P1 acceptance and list future sync review/reset design in the later roadmap.
- `doc/1-architecture-decisions.md` and `doc/2-offline-online-sync-decisions.md` — align the sync/security decisions with the clarified base scope.
- `tasks/todo.md` — keep preview/reset out of P1 and add it as future product work; retain separate verified sync and recovery blockers.

### Verification and status

- Documentation-only change; no application code, automated tests, build, browser state, or user data changed in this turn.
- The authenticated sync P1 remains open for the separate-browser/device check and password-recovery delivery/token/rate-limit verification recorded above.

## [2026-12-07] [P1 Account sync] — Final base-scope verification and visual review

### Goal

Finish the account/sync task against the clarified baseline: Later must defer all sync, Merge must authorize account/device exchange, account settings must persist, and recovery behavior must be verified. Remove the task only if all acceptance checks pass.

### Verification

- `docker compose exec -T node npm run test:client` — passed, 85 tests.
- `docker compose exec -T app php artisan test --compact` — passed, 117 tests and 1,780 assertions.
- `docker compose exec -T node npm run build` — passed; Vite production build completed successfully.
- Reused the concrete browser evidence already recorded above: on an isolated synthetic account, Later retained local-only changes and did not upload; Merge then uploaded the queued records exactly once, with the outbox cleared. Account settings persisted across reload and logout/login succeeded.
- Fresh visual review in the in-app browser at `http://127.0.0.1:18080/library/plants`: Persian RTL navigation, resource tabs, search controls, plant cards, and add/details actions rendered in the viewport. The browser inventory contained only the in-app browser; Chrome and Firefox were open to unrelated personal pages and were not used. This does not constitute a second-device sync check.
- Password recovery remains unverified end-to-end: the request returned a generic success status, but Mailpit received no reset notification in the earlier reproduction. The synthetic direct-SMTP message only established transport connectivity, not reset delivery. Invalid/expired token, rate limiting, and completed password-reset flow therefore remain open.

### Status, risks, and next steps

- All automated suites and the production build passed. Existing Later/Merge flow and local-vs-account content were browser-verified, and the final visual review found no clipping in the captured resource-center viewport.
- Keep the P1 task open. Acceptance is incomplete because no separate browser/device profile was available without interacting with unrelated personal browser pages, and password recovery delivery/token/rate-limit flows lack end-to-end evidence. The clarified scope excludes record-level preview/reset controls, so those are not blockers.
- No application data or credentials were changed in this final verification. The existing synthetic account remains available for follow-up.

## [2026-12-07] [Password recovery] — Correct reset-link application origin

### Goal

Diagnose why password recovery appeared not to work and fix the email path in the running Compose environment.

### Root cause

- Compose correctly configured SMTP to Mailpit (`MAIL_MAILER=smtp`, host `mailpit`, port `1025`), and the Laravel runtime read those values.
- At the time of diagnosis the live MySQL database had zero user rows, so recovery requests to the synthetic address were handled as unknown accounts. The controller intentionally returns the same generic status for known and unknown emails, so no message is sent for an unknown address.
- A known synthetic account proved delivery worked, but its reset message linked to `http://localhost:8000`; this project publishes the web app at `http://localhost:18080`. That incorrect origin made the received link unusable from the app's normal address.

### Changes

- `compose.yaml` — set `APP_URL` to `http://localhost:18080` for the web container.
- `tasks/todo.md` — record that Mailpit delivery and link origin are verified; retain unverified token-expiry, rate-limit, and full reset checks.

### Verification

- Recreated only the app container to apply the environment setting; MySQL and Mailpit were left running.
- Runtime configuration reported `app.url=http://localhost:18080`, `mail.default=smtp`, `mail.host=mailpit`, and port `1025`.
- Sent a reset notification to a synthetic `example.test` account. Mailpit received `Reset your password` addressed to the expected synthetic address; extracted URL used `http://localhost:18080/reset-password/...`.
- Requested that reset URL; the application returned HTTP 200 and rendered the reset form.
- `docker compose exec -T app php artisan test --compact --filter='password_reset'` — passed, 2 tests and 13 assertions.

### Status and remaining checks

- Fixed the concrete broken reset-link origin and confirmed local SMTP delivery.
- The full reset submission was not performed because it would change a credential; invalid/expired-token and rate-limit flows remain unverified. Unknown addresses continue to receive generic success feedback by design.
- The synthetic smoke-test account and messages remain in the local development database/Mailpit. No real user password or personal data was changed.

## [2026-12-07] [P1 Account sync] — Extend password recovery coverage

### Goal

Continue the account/sync task after the user authorized password changes for the synthetic test user; verify the complete recovery behavior and perform the requested visual check if the browser service is available.

### Changes

- `tests/Feature/AuthAndCrudTest.php` — add feature coverage for rejecting an expired reset token without changing the existing password, and throttling repeated reset email requests.
- `tasks/todo.md` — record password recovery delivery, link destination, one-time success, expiry, and throttle checks as verified. Keep the P1 task open for the independent-device sync check and production email provider selection.

### Verification

- Focused password recovery suite: `docker compose exec -T app php artisan test --compact --filter='password_reset'` — 4 passed, 23 assertions.
- Full Laravel suite: `docker compose exec -T app php artisan test --compact` — 119 passed, 1,790 assertions.
- Full client suite: `docker compose exec -T node npm run test:client` — 85 passed.
- Production build: `docker compose exec -T node npm run build` — succeeded.
- Mailpit received a reset email for a synthetic account. The link used `http://localhost:18080/reset-password/...`; requesting it returned HTTP 200 and rendered the reset form.
- Visual browser check could not run: CUA reported that local browser use is disabled in Work settings and listed no browsers. No screenshot was captured, and no unrelated personal browser was opened.

### Status and remaining checks

- Recovery now has delivery and URL smoke-test evidence plus automated success, one-time-use, expiry, and throttle coverage. A test account credential was changed only in the isolated automated test database; no live account password was changed.
- The account/sync P1 remains open because there is no safe separate browser/device profile available for the independent-device acceptance check. The requested visual review remains unverified until browser access is re-enabled. Production email still needs an operational provider before release.

## [2026-12-07] [P1 Account sync] — Verify device bootstrap and isolate account settings

### Goal

Continue the remaining account/sync work: verify data reaches a distinct device identity, ensure guest preferences cannot affect account-owned display settings, run the full relevant suites, and attempt the requested visual browser check.

### Changes

- `resources/js/local-preferences.js` — add a guarded helper that applies display preferences only to guest pages.
- `resources/js/app.js` — stop guest-localized display preferences from overwriting the authenticated page's server-provided locale and calendar.
- `tests/js/local-storage.test.js` — add a regression asserting guest preferences are ignored for authenticated workspace display and still apply to guests.
- `tests/Feature/SettingsAndTasksTest.php` — verify a plant pushed by device A appears once in device B's bootstrap, while another user's plant remains excluded; verify the second device is registered on its following pull.
- `tasks/todo.md` and this log — record completed regression/integration checks and retain only the real-browser visual and production mail setup blockers.

### Verification

- Test-first red for authenticated preference isolation — failed because `applyGuestPreferencesToBody` did not exist.
- Focused preference regression — passed, 1 test.
- Focused two-device integration — passed, 1 test and 10 assertions. An initial assertion expecting bootstrap itself to register device B failed; tracing the actual client sequence showed it registers on the subsequent pull, and the test now follows that sequence.
- Full Laravel suite: `docker compose exec -T app php artisan test --compact` — 120 passed, 1,800 assertions.
- Full client suite: `docker compose exec -T node npm run test:client` — 86 passed.
- Frontend build: `docker compose exec -T node npm run build` — succeeded.
- Visual browser attempt — unavailable. `cua.getState()` returned no browser inventory and reported local browser use disabled in Work settings. No screenshot was captured, and no unrelated personal browser was used.

### Status and remaining checks

- Account preference isolation now has a regression guard. Distinct device identities and owner-scoped bootstrap have server integration coverage; previous same-browser manual checks already verified consent and merge.
- Keep the P1 task open until the visual flow is confirmed in a real separate browser/profile. Browser use must be enabled in Work settings first.
- A production mail service cannot be selected and verified without the user's provider choice and credentials. Local Mailpit delivery and the correct reset URL are verified; no real service credentials were requested or stored.
