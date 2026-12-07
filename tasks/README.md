# Task and Documentation Workflow

## Read before work

1. Read this file, `plan.md`, `todo.md`, and `spec.md`.
2. Read the relevant architecture and UI/UX documents under `../doc/`.
3. Review `archive/` before implementing work that may already be complete.
4. Inspect the current code and tests. Treat these documents as intent, not proof that code still behaves as described.

## Sources of truth

- `spec.md` describes product behavior and user-visible contracts.
- `plan.md` describes order, dependencies, and acceptance gates.
- `todo.md` contains only open work. Remove an item after a concrete verification result confirms completion; do not retain checked-off items here.
- `archive/` summarizes completed milestones for future reference.
- `work-log.md` records dated goals, changes, verification, risks, and next steps.
- `doc/` records product, architecture, runtime, and quality constraints.

If documents disagree with implementation or each other, record the discrepancy, verify current behavior, and update the relevant source of truth. Do not revive completed archived work without new evidence.

## Engineering workflow

- Use test-first development for behavior changes: identify or add a focused regression test, run it, make the change, and run the focused test again.
- Run the relevant full test suite and build before marking a behavior task complete.
- Use the Codex in-app browser for requested visual checks. Inspect RTL and LTR, error/success states, keyboard behavior, and the relevant mobile widths.
- Do not change or reset user data to make a test pass. Use a dedicated test workspace or restore the exact prior settings after a reversible test.
- Do not claim authenticated sync verification without an authenticated test account and a concrete browser or integration result.
- Keep maintained documentation and tasks in English. Product copy can be localized in the application, but explanations in this repository must remain English.

## Before delivery

Update `todo.md` only after verification. Record the goal, changed files, exact commands and results, browser evidence, risks/limitations, and next steps in `work-log.md`. Keep the final summary aligned with those results.
