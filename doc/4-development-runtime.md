# Development Runtime

## Supported environment

Run Laravel, PHP, Composer, Node, npm, MySQL, and Mailpit through Docker Compose. Host PHP and Node versions are not the project's runtime baseline.

| Service | Runtime | Purpose | Local address |
|---|---|---|---|
| `app` | PHP 8.4, Laravel, Composer | Web app, Artisan, migrations, PHP tests | <http://localhost:18080> |
| `node` | Node 22, npm, Vite | Client tests and frontend build | <http://localhost:15173> |
| `mysql` | MySQL 8.4 | Account-backed runtime database | Compose network only |
| `mailpit` | Mailpit | Development email inspection | <http://localhost:8025> |

The browser LocalStore is separate from the MySQL container. It uses SQLite WASM on OPFS when supported. Laravel feature tests use SQLite in-memory where configured.

## Start and inspect services

From the directory containing `compose.yaml`:

```powershell
docker compose up -d --build
docker compose ps
docker compose logs -f app
docker compose logs -f node
```

If `.env` is absent, create it from the project template and review local settings:

```powershell
Copy-Item .env.example .env
```

Do not commit or document production secrets.

## Common commands

```powershell
docker compose exec app php artisan migrate
docker compose exec app php artisan route:list
docker compose exec app php artisan test --compact
docker compose exec app composer audit
docker compose exec node npm run test:client
docker compose exec node npm run build
docker compose exec node npm audit
```

Use Composer through `app` and npm through `node` so commands use the supported runtime versions. Keep dependency lockfiles unchanged unless the task requires dependency work.

## Browser verification

After automated checks, review the changed user flow in the Codex in-app browser. Check the active locale, direction, validation, success/error states, console errors, and relevant responsive widths. OPFS is origin-bound and can be locked by multiple active tabs; use one browser tab for local-workspace checks when possible.

## Safe shutdown

Stop services without deleting their data:

```powershell
docker compose stop
```

Remove project containers and network while preserving volumes:

```powershell
docker compose down
```

`docker compose down -v` deletes database and development storage volumes. Do not use it for routine cleanup.

## Release checks

Before release, run the PHP and client suites, frontend build, dependency audits, migrations against supported databases, and browser coverage for guest/authenticated flows, all five locales, all three calendars, consent, and responsive breakpoints. Select and verify production email, HTTPS, secret management, and server backup/retention providers before deployment.
