# Phase 1C.2G — Patient health literacy

Completed verification: 7 November 2026. This milestone adds a presentation layer; it does not rewrite clinical records or persist annotations.

## Implementation

1. **Surfaces:** Patient Nutrition Plan Preview; shared Today/Plan engagement views; approved patient-copy Consultation Summary and Nutrition Care Plan; patient-visible educational text. Internal letters and practitioner notes are excluded.
2. **Service:** `app/Services/AI/HealthLiteracyService.php` uses the existing provider abstraction. No provider or dependency was added.
3. **Schema:** Each annotation has an id, source type/section/signature, exact term, Unicode codepoint range, explanation, locale, review state and origin. The model supplies an exact occurrence index; the server calculates and validates offsets.
4. **Exact matching:** Missing sections/terms, spelling changes, invalid occurrences/ranges, duplicate and overlapping annotations, unsupported JSON fields and configured limit violations are rejected.
5. **Preservation:** Only patient-facing section strings are submitted. Source strings remain unchanged; rendering attaches metadata and creates text nodes rather than model HTML. Transcript, SOAP, ADIME, PES, internal notes and history are untouched.
6. **Review:** Not reviewed, accepted, needs changes and rejected are supported. Editing resets review. Only accepted, current-source, matching-locale annotations appear to patients.
7. **Manual entry:** Choose a source section, enter its exact term, select the occurrence and write an explanation. No AI request is made.
8. **Regeneration:** An explicit single-item action sends the exact target, bounded local context, current explanation and requested language. No automatic retry; a failure preserves existing annotations.
9. **Invalidation:** Deterministic FNV signatures plus exact source snapshots detect source changes. Stale annotations stop displaying and require practitioner action; restoring text does not automatically accept them.
10. **Patient interaction:** Subtle dotted-underlined terms open a click/tap explanation panel. One plan annotation model is shared across preview and engagement views.
11. **Print:** Accepted explanations appear in an end glossary. Editors, popovers, check-in controls, navigation and the skip link are excluded from standalone plan printing.
12. **Languages:** FR/EN labels and deliberate explanation-language selection; normalized `preferred_language` foundation. Original source language is never silently translated.
13. **Accessibility:** Semantic buttons, accessible names, expanded/control relationships, keyboard opening, Escape/Close dismissal and focus return. Terms wrap and the mobile panel fits the viewport.

## Files

Created:

- `config/health-literacy.php`
- `app/Services/AI/HealthLiteracyService.php`
- `app/Http/Controllers/HealthLiteracyController.php`
- `lang/en/health_literacy.php`
- `lang/fr/health_literacy.php`
- `resources/views/components/health-literacy/editor.blade.php`
- `resources/js/health-literacy.js`
- `tests/Feature/HealthLiteracyTest.php`
- `tests/Frontend/health-literacy.test.mjs`
- `docs/patient-health-literacy.md`

Modified:

- `routes/web.php`
- `resources/js/patient-plan-preview.js`
- `resources/js/patient-engagement.js`
- `resources/js/nutrition-plan.js`
- `resources/js/clinical-documents.js`
- `resources/views/components/nutrition-plan/engagement.blade.php`
- `resources/views/components/consultations/nutrition-plan.blade.php`
- `resources/views/components/consultations/clinical-documents.blade.php`
- `resources/css/consultations.css`
- Generated Vite assets and manifest under `public/build`.

## Verification

14. **Build:** `npm run build` passed, including the final standalone print CSS fix.
15. **PHP:** `php artisan test --compact` returned 124 passed and one known unrelated failure (2,788 assertions). `AppointmentPreviewTest` line 63 rejects the unchanged practitioner header name “Camille Bernard”. The latest focused health-literacy run passed all 11 tests / 72 assertions. PHP syntax checks passed.
16. **Frontend:** `node --test tests/Frontend/*.test.mjs` passed all 74 tests. Coverage includes exact Unicode occurrences, review/reset/invalidation, manual annotations, local regeneration payloads, failure preservation, allowed surfaces, safe rendering, keyboard interaction and glossary behavior. All automated provider tests use HTTP fakes.
17. **Real Chrome:** One successful paid English generation produced two definitions. Verified unchanged source, initially unreviewed annotations, accept, edit/reset, reject, accepted-only patient display, Today/Plan sharing, click/Escape panel behavior, source-change invalidation and manual entry. No additional paid generation was used.
18. **Responsive:** English preview/editor/panel inspected at 390, 768, 1024 and 1440 pixels. Terms wrapped and panels fitted without visible horizontal overflow. French desktop controls and exact-term manual annotation were also verified.
19. **Final French print:** On port 8000, added and accepted “fibres solubles” manually. Chrome print preview contained the unchanged source and accepted French glossary, with no editor, popover, check-in controls or skip link. Two pages rendered; glossary flowed to page two. Printing was cancelled without saving. Browser-owned headers and footers follow the user's print settings.
20. **Limitations:** This remains an in-memory fictional POC: reload/navigation clears annotations; no database or browser storage was added. Conservative deterministic advice/personalization screening cannot establish medical correctness, so practitioner review remains required. Patient-document integration and single-item regeneration were checked with automated fakes, without an additional paid live document/regeneration request. The existing PHP Xdebug extension-loading warning remains unrelated and unchanged.

Test logs are in `storage/framework/testing/health-literacy-focused.txt`, `health-literacy-frontend.txt` and `health-literacy-php.txt`.

## Preview

- French: `http://127.0.0.1:8000/fr/previews/patient/plan`
- English: `http://127.0.0.1:8000/en/previews/patient/plan`

Use the existing running Laravel server on port 8000. If starting a new local session, run `php artisan serve --host=127.0.0.1 --port=8000` and compile assets with `npm run build`.

Stopped after Patient Health Literacy. No subsequent milestone or production persistence was started.
