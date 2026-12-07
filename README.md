# Green Home

Green Home is an offline-first plant-care application for tracking plants, growing media, fertilizers, care schedules, and their due tasks. It supports guest workspaces on the current device and optional account synchronization.

## Development environment

Run the application from the repository root with Docker Desktop and Docker Compose v2:

```powershell
docker compose up -d --build
```

- Laravel application: <http://localhost:18080>
- Vite development server: <http://localhost:15173>
- Mailpit: <http://localhost:8025>

The supported development runtimes are PHP 8.4 in `app`, Node 22 in `node`, MySQL 8.4 in `mysql`, and Mailpit in `mailpit`. See [Development Runtime](doc/4-development-runtime.md) for commands, service details, and safe cleanup.

## Product and architecture

- The product and agent brief is [here](doc/0-product-and-agent-brief.md).
- Current architecture decisions are in [Architecture Decisions](doc/1-architecture-decisions.md).
- Offline storage and synchronization decisions are in [Offline/Online Sync](doc/2-offline-online-sync-decisions.md).
- Interface and accessibility requirements are in the [UI/UX Quality Contract](doc/3-ui-ux-quality-contract.md).
- Product behavior is specified in [tasks/spec.md](tasks/spec.md).

## Delivery workflow

Read [tasks/README.md](tasks/README.md) first. The active roadmap is [tasks/plan.md](tasks/plan.md), actionable open work is [tasks/todo.md](tasks/todo.md), completed baseline work is archived under [tasks/archive](tasks/archive/2026-11-14-completed-baseline.md), and verification history is recorded in [tasks/work-log.md](tasks/work-log.md).

## Product invariants

- The application supports Persian, English, Arabic, German, and French, with RTL or LTR direction selected from the active locale.
- Guests can use core plant-care features without signing in. Sign-in is required only to synchronize a workspace with an account.
- A guest workspace stays on the device until the user explicitly approves synchronization.
- Stored dates use Gregorian ISO values. The selected calendar controls input and display; supported calendars are Solar Hijri, Lunar Hijri, and Gregorian.
- Care schedules and tasks must not silently disappear. Deletions that must synchronize use tombstones.
- Scientific recommendations and fertilizer doses must not be invented. Use verified source data or clearly indicate that it is unavailable.
