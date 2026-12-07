# UI/UX Quality Contract

Every new or changed screen must follow this contract. Record an intentional exception and its reason in `tasks/work-log.md`.

## Interaction states

Create, update, delete, import, and synchronization actions must communicate the relevant states:

- **Idle:** action is available and its effect is clear.
- **Loading:** prevent duplicate submission and announce progress to assistive technology.
- **Success:** show confirmation only after the operation has actually persisted.
- **Error:** keep the form open, preserve valid input, and explain the failure.
- **Retry:** provide a direct retry for recoverable network or synchronization errors.
- **Empty:** explain what is missing and show a useful next action when one exists.

## Language and direction

- Application-owned strings must come from translation resources in all five supported locales: `fa`, `en`, `ar`, `de`, and `fr`.
- This includes shared navigation, labels, hints, placeholders, validation, status text, catalog descriptions, modal content, notifications, and dynamic client-side copy.
- User-entered names and notes, scientific names, commercial product names, and technical identifiers may remain as data.
- `html lang`, `dir`, visible copy, and selected language must agree on first render, after save, after reload, and after route navigation.
- Do not use untranslated English browser validation for Persian or another active locale when an application message is available.

## Components and visual meaning

- Use semantic roles for primary, success, warning, danger, information, surface, and border colors.
- Buttons need consistent primary, secondary, outline, danger, and ghost variants, with visible focus, disabled, loading, and hover states.
- Related task actions on a card should have consistent target size and alignment.
- Color must not be the only carrier of status.
- Dialogs are viewport-centered, content-sized, constrained on small screens, and closed only by a clear action or a documented outside-click policy.

## Forms and accessibility

- Every input has an associated label and stable identifier.
- Invalid fields use `aria-invalid="true"` and connect to the error text with `aria-describedby`.
- Focus the first invalid field after a failed submit.
- Preserve values after validation or network failure.
- Use keyboard-operable controls and a visible focus indicator for interactive cards, links, and buttons.
- Maintain sufficient text contrast, including muted helper text.

## Mobile and responsive behavior

- Review core pages at widths 320, 375, 768, 1024, and 1440 CSS pixels.
- The mobile navigation must remain reachable, fit its labels, and avoid obscuring content.
- No unintended horizontal page scrolling is permitted. Long text must wrap without collapsing adjacent controls.
- Dialogs, date ranges, task actions, and forms must remain usable at 320px wide with touch targets appropriate for mobile use.

## Data trust

- Pair a scientific reference with the exact species/resource identity it supports.
- Do not fabricate care intervals, fertilizer doses, or scientific sources.
- When a source cannot be verified, omit the source link or label it as unverified.
