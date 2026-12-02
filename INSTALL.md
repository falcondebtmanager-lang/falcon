# Falcon Portal

The workspace now contains a runnable Laravel 12 app with the Falcon overlay merged in. Local development uses a SQLite file at `database/database.sqlite`.

## Run locally

    cp .env.example .env
    php artisan key:generate
    npm install
    npm run build
    php artisan migrate --seed
    php artisan serve

Login portals are separated by role:

    Client portal:      /login
    Falcon staff portal: /falcon/login

Each portal rejects accounts from the other role, and guests hitting
staff-only pages are redirected to the staff portal. On first login you will
be asked to set up two-factor authentication (any authenticator app). In the
`local` environment the seeder creates:

    Falcon admin: admin@falcon.test / Falcon-Demo-2026!  -> /falcon/login
    Client owner: owner@acme.test  / Falcon-Demo-2026!  -> /login

In production no demo accounts are created; use `php artisan falcon:create-admin`.

Two-factor authentication is enforced automatically when `APP_ENV=production`.
Override it with `TWO_FACTOR_REQUIRED=true` (force on) or `false` (disable) in
`.env`; it is currently disabled for local development.

SQLite settings in `.env`:

    DB_CONNECTION=sqlite
    DB_DATABASE=database/database.sqlite
    DB_FOREIGN_KEYS=true

Create the database file before migrating if it does not exist:

    New-Item -ItemType File -Path database/database.sqlite

`bootstrap/app.php` already registers:

- `SecurityHeaders` globally
- `EnsureActiveAccount` on the `web` group
- the `2fa` middleware alias

## Optional production storage

The app defaults to the local filesystem. To use Cloudflare R2:

1. Add the `r2` disk to `config/filesystems.php`.
2. Run `composer require league/flysystem-aws-s3-v3 "^3.0"`.
3. Set `FILESYSTEM_DISK=r2` and the `R2_*` values in `.env`.

## Included

- Auth: login/logout, TOTP two-factor setup + challenge (enforced in production), hashed one-time recovery codes
- Invitations: issue (email logged locally), accept/register flow, expiry
- Dashboards for Falcon staff and client users
- Client management (Falcon admin) and user management with role assignment
- CSV upload pipeline: parse, auto-detect/column mapping, validation, duplicate detection, row exclusions, confirm import
- Cases: list/filter, detail, timeline events, status/stage/assignment updates, client-visible vs internal notes
- Audit log UI (Falcon users)
- Migrations, models, enums, tenant `ClientScope` / `BelongsToClient`, encrypted sensitive debtor fields
- `AuditLogger`, Falcon middleware, `falcon:create-admin`

## Notes

- SQLite does not support the Postgres append-only trigger for `audit_logs`; `AuditLog` still blocks updates/deletes in application code.
- Jobs and console commands do not apply `ClientScope`; always filter by `client_id` explicitly there.
- `BatchStagingRow` has no `client_id`; only reach it through an authorised batch.
- CSV imports are processed synchronously; move parsing/import into queued jobs for large files.
- The 2FA setup screen displays the secret and `otpauth://` URI for manual entry (no QR rendering yet).
- `SCANNER_DRIVER=null` is for development only; never use it in production with real data.
