# Sève

Laravel 13 + Blade, Bootstrap 5, jQuery and Vite. French is the default language, with English available through locale-prefixed URLs. The UI kit and `/previews/` routes remain development references. Phase 1D.1 adds a separate MySQL-backed local clinical workflow at `/{locale}/nutritionist/patients` and `/{locale}/nutritionist/consultations`.

## Quick start from the database backup

The repository includes a full MySQL backup of the development database at [database/backups/nutrition_saas.sql.gz](database/backups/nutrition_saas.sql.gz). It was taken on 24 November 2026 and contains the schema, migrations table, the Ciqual 2025 food reference data, and the demo practice, accounts, patient, consultation, care plan, documents and check-ins.

All demo data is fictional. The one consultation transcript was recorded for testing and anonymised in this backup.

```bash
# 1. Install dependencies
composer install
npm ci && npm run build

# 2. Configure the environment
cp .env.example .env          # PowerShell: Copy-Item .env.example .env
php artisan key:generate
# Edit .env: DB_CONNECTION=mysql, DB_DATABASE=nutrition_saas, DB_USERNAME, DB_PASSWORD

# 3. Restore the database (MySQL 8.x)
mysql -u root -p -e "CREATE DATABASE nutrition_saas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
gunzip -c database/backups/nutrition_saas.sql.gz | mysql -u root -p nutrition_saas
php artisan migrate            # additive only; nothing to run if the backup is current

# 4. Start the app
php artisan serve --host=127.0.0.1 --port=8000
```

On Windows without `gunzip`, extract the `.gz` with 7-Zip and run `mysql -u root -p nutrition_saas < nutrition_saas.sql`. Do not run `migrate:fresh` or `db:wipe` against the restored database.

### Demo accounts

| Role | Sign-in page | Email | Password |
|---|---|---|---|
| Practitioner (nutritionist) | http://127.0.0.1:8000/en/login | `camille.bernard@example.test` | `Seve-Local-2026!` |
| Patient | http://127.0.0.1:8000/en/patient/login | `petit@save.com` | `Patient-Local-2026!` |

Neither account has multi-factor authentication turned on. Replace `/en/` with `/fr/` for French, which is the default language.

After signing in, the practitioner sees **Patients**, **AI Consultations**, **Nutrition tools** and **Help & FAQ**. The patient (Camille Petit) sees **Today**, their approved nutrition plan, check-ins, shared documents and **Help & FAQ**.

These credentials are for local development only. Change them, or restore without the demo accounts, before using the backup anywhere else.

The other staff accounts in the backup (`*.qa@example.test`) were used for access-control QA. Accounts with MFA turned on depend on the original `APP_KEY`, so they will not sign in after `key:generate` on a new machine.

### AI features

Transcription, consultation notes and care plan generation need an AI provider key in `.env` (`OPENROUTER_API_KEY` or `OPENAI_API_KEY`) and `AI_ENABLED=true`. Without a key, all saved records and manual editing still work.

## Run locally

Requirements: PHP 8.3+, Composer 2, and Node 20.19+ or 22.12+ (this workspace uses PHP 8.5 and Node 24).

Dependencies and the local application key are already installed in this workspace. Start the preview with:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

For a fresh checkout:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
npm.cmd ci
npm.cmd run build
php artisan serve --host=127.0.0.1 --port=8000
```

Only copy `.env.example` if `.env` does not exist. The generated `.env` is private and ignored by Git. On macOS/Linux use `cp` and `npm` instead of the PowerShell/Windows commands above.

Preview:

- http://127.0.0.1:8000/fr/ui-kit
- http://127.0.0.1:8000/en/ui-kit
- http://127.0.0.1:8000/ redirects through `/fr` to the French preview.

To develop frontend assets with hot reload, run `npm.cmd run dev` in a second terminal while Laravel serves the application. Use `npm.cmd run build` for compiled assets.

## Verify

```powershell
npm.cmd run build
php artisan test
php vendor/bin/pint --test
php artisan view:cache
```

Build assets before the feature tests. Automated tests force isolated SQLite `:memory:` and do not refresh development MySQL. The stored clinical routes require MySQL, the core migration and the local/testing-only fictional development seed. Sessions/cache still use files and queues use the synchronous driver.

The component library lives in `resources/views/components/ui/`; the full catalog is demonstrated at the UI-kit URLs above. Each language has a matching translation dictionary with 239 keys. Navigation, buttons, cards, status, alerts, toast, modal, tabs, accordion, spinners, empty states, pagination, form controls, table filters, avatars, progress and activity timeline are included.

See [Milestone 1 notes](docs/milestone-1.md) for the original foundation and environment notes. Those notes describe the original milestone rather than the current application scope.

## Phase 1D.1 — stored clinical development workflow

Create the local development MySQL database named in your private `.env`, start MySQL, then run:

```powershell
php artisan migrate
php artisan db:seed --class=DevelopmentClinicalSeeder
npm.cmd run build
php artisan serve --host=127.0.0.1 --port=8000
```

These commands do not reset existing records. Do not use destructive `migrate:fresh` against an existing database.

- http://127.0.0.1:8000/fr/nutritionist/patients
- http://127.0.0.1:8000/en/nutritionist/patients
- http://127.0.0.1:8000/fr/nutritionist/consultations
- http://127.0.0.1:8000/en/nutritionist/consultations

Stored routes use a fictional seeded practice/practitioner only in local/testing and fail closed elsewhere. They are not production-authenticated clinical software. Only patients, consultations, explicitly saved transcripts and reviewed consultation documentation are persisted. Other modules remain separate development previews.

See [the Phase 1D.1 completion report](docs/core-application-persistence.md) for schema, authorization boundaries, files, setup, browser verification and test results.


## Phase 1D.3 — stored documents and patient explanations

With the existing configured WAMP database running, use `php artisan migrate` (additive only), `npm run build`, then `php artisan serve --host=127.0.0.1 --port=8000`. Do not reset or reseed an existing development database.

Open a saved consultation and choose Documents. Generate or load a clearly fictional draft, review it, and explicitly Save draft. Approval locks the saved document. Saved patient-copy documents and approved plans link to the explanation editor; use Save explanations to persist manual/AI definitions and review states.

See [the Phase 1D.3 report](docs/document-health-literacy-persistence.md) for schema, routes, security boundaries, tests, verification and limitations. Existing Phase 1D.1 setup notes above describe the earlier milestone; plans, engagement, documents and explanations now have their own explicit persistence flows.

## Phase 1E security and production architecture

The [Phase 1E.1 report](docs/phase-1e1-report.md) records final real Chrome/responsive closure. The [Phase 1E.2 report](docs/production/phase-1e2-report.md) links the proposed hosting, recovery, data-lifecycle and release architecture. No production deployment or compliance certification is claimed.

`AI_ENABLED=false` disables generation/transcription while stored records and manual work remain accessible. Outside local/testing it defaults off; provider approval declarations are also required. Keep the real local `.env` unchanged unless intentionally configuring this switch. See [AI operations](docs/production/providers-and-ai.md) for config-cache/reload requirements. `GET /up` returns minimal liveness status. `php artisan seve:security-check` reports bounded readiness gaps without secrets; local WAMP warnings are expected and do not certify production readiness. No schema migration is required for Phase 1E.2.
