# Milestone 1 â€” Foundation

The workspace was empty. Laravel 13 was initialized for the installed PHP 8.5 / Composer 2.9 environment. No migrations have been run and no database is required. MySQL connection placeholders are ready for a later phase. The generated User model, factory, seeder and starter migrations were removed; authentication and business features are out of scope.

## Project files

The standard Laravel skeleton includes `artisan`, `bootstrap/`, `config/`, `public/index.php`, `app/Providers/`, `routes/console.php`, storage scaffolding, PHPUnit configuration and dependency lockfiles.

Milestone-specific files:

- `config/localization.php`: supported language registry and French default.
- `config/app.php`, `.env.example`, `.env`: application identity and French locale; local file sessions/cache and synchronous queues.
- `routes/web.php`: root redirect, locale landing redirects and named UI-kit route.
- `app/Http/Middleware/SetLocale.php`: URL locale validation, application locale and session preference.
- `app/Support/LocaleUrl.php`: current named route, path parameters and query preservation.
- `lang/fr/ui.php`, `lang/en/ui.php`: all interface copy.
- `resources/views/layouts/app.blade.php`: document shell, locale, metadata and Vite assets.
- `resources/views/partials/{brand,header,footer}.blade.php`: reusable shell and language switcher.
- `resources/views/pages/ui-kit.blade.php`: identity, palette, typography, spacing, buttons and form specimen.
- `resources/css/app.css`: Bootstrap import, design tokens, responsive styles and accessible interaction states.
- `resources/js/app.js`: Bootstrap collapse, jQuery, AJAX defaults and local-only form demonstration.
- `package.json`, `package-lock.json`, `vite.config.js`: Bootstrap 5, jQuery and Vite; no frontend framework or Tailwind.
- `composer.json`, `composer.lock`: Laravel dependencies and setup scripts without migrations or queue workers.
- `tests/Feature/LocalizationTest.php`: rendering, redirects, session, language links and translation parity.
- `README.md`, `docs/milestone-1.md`: setup and implementation notes.

## Localization contract

- `/` always redirects to `/fr`, even when an English preference exists, as required.
- `/fr` and `/en` redirect to their localized UI-kit pages.
- The explicit URL locale takes precedence and updates `session('locale')` on every localized request. No browser language detection is used.
- Each language link targets the current named route and retains path/query parameters. JavaScript additionally keeps the current fragment. No arbitrary external redirect is accepted.
- Native language names and language codes live in the central registry; all other interface wording uses translation keys. Colour hex values and numeric spacing specimens are design data.
- Add a locale to `config/localization.php` and provide its translation file to extend the architecture. Rebuild route/config caches after changing the registry. Database settings and translation administration are deliberately deferred.

## Design decisions

SÃ¨ve is provisional branding, with an original inline leaf mark. Navy and teal pair with a warm neutral identity card, system sans-serif typography and Georgia editorial accents. No external fonts, images or CDN assets are required. The requested muted and teal tokens remain in the palette; stronger companion colours are used for small text and white-on-teal interaction states.

Spacing follows a 4 px base. Shared tokens cover typography, colour, border, radius, shadow, motion, hover/active and keyboard focus. The Bootstrap grid stacks on smaller screens; navigation collapses below 768 px. Motion respects the reduced-motion preference. This is a basic foundation preview, not the complete component library.

The form is a client-only specimen with native required-field validation and an accessible status message. Fields intentionally have no submission names. No AJAX calls, data storage or business endpoints are implemented.

## Verification

Run `npm run build`, `php artisan test`, `php vendor/bin/pint --test` and `php artisan view:cache`. Feature tests need the asset build first, so rendered pages include the actual Vite manifest. No test database is accessed. HTTP smoke checks cover both locale previews, and browser checks cover the language switch and responsive preview.

The installed CLI PHP reports an existing Xdebug DLL mismatch (PHP 8.4 extension configured under PHP 8.5). Laravel and tests run successfully despite this warning. Correct the extension in the machine PHP configuration separately if debugging is needed.

### Milestone 1 results

- Vite production build: passed (Bootstrap CSS and jQuery/Bootstrap JS bundled locally).
- Laravel feature suite: 5 tests, 29 assertions passed.
- Pint and Composer validation: passed.
- Blade template compilation: passed.
- Live HTTP checks: French and English previews returned 200 with the correct HTML language and clean switch URLs.
- Chrome: desktop French/English rendering and live FR-to-EN switch verified; responsive layouts inspected at 574 px and 375 Ã— 812 px. Mobile navigation expands, specimens stack, and the local form shows its success status after submission.
- No database tables were created and no models or migrations remain.

## Milestone 2 â€” Reusable UI kit

The existing design tokens, localized routes and shell were extended in place. Anonymous Blade components under `resources/views/components/ui/` provide configurable navigation, breadcrumbs, dropdowns, controls, cards, stat cards, badges, alerts, toasts, modals, progress, avatars, empty states, pagination, table, toolbar and activity timeline. The full bilingual kit at the existing preview URLs demonstrates those components alongside forms, Bootstrap tabs and accordions.

Bootstrap's local JavaScript modules power collapse, dropdown, alert, toast, modal, tab and accordion behavior. jQuery handles the demonstration form status and live table search/filter. The confirmation, pagination links, upload field and all sample records remain local visual demonstrations.

All visible component copy is in the matched `lang/fr/ui.php` and `lang/en/ui.php` dictionaries (239 keys each). Relevant verification: `npm.cmd run build`, `php artisan test --compact` (6 tests / 42 assertions), `php vendor/bin/pint --test`, and `php artisan view:cache`.

