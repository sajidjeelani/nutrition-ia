# Phase 1D.1 — Core application persistence

Completed on 7 November 2026. The stored development workflow now covers practice → practitioner → patient → consultation → transcript → reviewed documentation. Other Phase 1C modules remain previews; no new AI feature was added.

## Architecture and behavior

1. **Existing structures:** Laravel 13 had no User model, authentication scaffolding, domain models, migrations, factories, seeders, tenancy concepts or policies. Patient/consultation pages used configuration fixtures and browser memory. MySQL was configured, but the local service was stopped and the configured `nutrition_saas` database did not exist. PHPUnit already selected SQLite `:memory:`.
2. **Migration:** `2026_11_07_000001_create_clinical_foundation.php` creates only practices, practitioners, patients, consultations, consultation_transcripts and consultation_documentations. Clinical tables explicitly use InnoDB for foreign keys/transactions. No audio, plans, appointments, engagement, letters, health-literacy or provider-diagnostic tables were added.
3. **Relationships:** Practice has practitioners, patients and consultations. Consultation belongs to all three and has one transcript and one current documentation record. Patient/consultation public routes use ULIDs; internal relationships use numeric keys. Dates have date/datetime casts. There is no practitioner credential store or duplicate authentication model; a User relationship is deferred because no User architecture exists yet.
4. **Practice scoping:** The server resolves the current practice before every clinical route. All public-id lookups begin with a practice constraint. Policies independently verify ownership. Composite foreign keys prevent consultation patient/practitioner assignments across practices. Browser ownership fields are prohibited or never used for assignment.
5. **Practitioner resolver:** `CurrentPractitioner` resolves the seeded active practitioner from the configured active development practice only in local/testing. Production and other environments return 403; there is no fictional production fallback. This is a development authorization foundation, not production authentication.
6. **Patient persistence:** Server-backed list, escaped prefix search over first name/last name/email, allowlisted sorting, status filter, ten-row pagination, create, show and edit. Server validation bounds names/contact/reference, validates optional email and past/today DOB, and allows FR/EN preference. No calculated age is stored.
7. **Archive and local deletion:** Archive changes status and sets `archived_at`. Archived records disappear from the default directory and remain filterable and viewable. Archived patients stay read-only. In the local environment, active clinical owners and admins can explicitly confirm permanent deletion of a patient and their stored clinical history and dedicated portal account. Deletion preserves audit entries and detaches references to deleted records. Linked privacy cases are protected and prevent deletion. This local action is unavailable in production.
8. **Consultation persistence:** Opening setup is read-only. Explicit Start creates an in-progress consultation using the current server-resolved practice/practitioner and scoped patient. Reason, preparation notes, language, status, timestamps and saved time are stored.
9. **Transcript:** Only explicit Save Draft persists transcript content. Whitespace-only content never creates an empty transcript row. Intentional submitted transcript whitespace is retained. Existing temporary capture/transcription/cleanup remains; no raw audio, provider response or credentials enter the database.
10. **Documentation:** A validated structured JSON `content` column matches the existing general/SOAP/ADIME/PES editor. A separate JSON `review` column retains review states and active format. This avoids dozens of parallel columns and keeps one current record per consultation. Unknown keys, invalid shapes/types and out-of-bound text are rejected; raw provider JSON is not stored.
11. **Save Draft:** Explicit POST only; no autosave and no writes when AI output arrives. The selected format must be fully reviewed with no clarification flags. Other fully reviewed formats are saved too; unreviewed alternate AI formats are excluded. PES needs separate explicit review. The button disables while saving. Failed saves retain current browser edits and show localized feedback.
12. **Complete Consultation:** A separate checkbox-confirmed action checks saved transcript, saved documentation and selected-format review criteria server-side. It sets completed/ended time and reviewed documentation status. It does not finalize a record merely because generation or Save Draft succeeded.
13. **Reopening:** Draft/review workspaces hydrate the stored transcript, edited documentation, selected format and review states. Completed records default to read-only and workspace URLs redirect to the saved view. Formal amendment/version history and a completed-record editing workflow are deferred.
14. **Transactions/concurrency:** Save and completion use database transactions and row locks. Unique consultation foreign keys plus `updateOrCreate` prevent duplicate transcript/documentation rows on repeated saves. A simulated transcript insert failure proves that documentation and consultation changes roll back. A newly saved transcript without replacement documentation invalidates the older documentation review. Advanced optimistic locking is not implemented.
15. **Routes:** Locale-prefixed `/nutritionist/patients` index/create/store/show/edit/update/archive; patient-scoped consultation setup/start; `/nutritionist/consultations` index/show/workspace/save/complete/analyze/document. Names use `clinical.patients.*` and `clinical.consultations.*`. Existing language switching preserves the route and public id.
16. **Preview compatibility:** Existing `/previews/` routes remain separate and retain fixtures. Stored pages visibly identify the local database boundary. Stored patient profiles show actual consultation history, latest saved follow-up/goals when available, and explain that later modules are not linked. The scribe reuses the existing recorder/provider services. Persisted workspaces do not pretend that fictional nutrition plans/letters belong to stored patients.
17. **Seeds/factories:** Six domain factories; idempotent local/testing-only development seeder for a fictional Sève practice, Camille Bernard and Léa Martin (`example.test` email). No clinical consultation is silently seeded as completed. A clearly labelled local verification-example control can load runtime transcript/documentation without an AI request; it does not save or pre-review anything.
18. **Appointment regression:** The old test rejected “Camille Bernard” anywhere in the dashboard, including the legitimate practitioner header. It now checks the explicitly marked appointment region using DOM XPath. Practitioner identity and appointment behavior were not changed.

## Files

19. **Created**

- `database/migrations/2026_11_07_000001_create_clinical_foundation.php`
- `database/seeders/DatabaseSeeder.php`, `DevelopmentClinicalSeeder.php`
- `database/factories/{Practice,Practitioner,Patient,Consultation,ConsultationTranscript,ConsultationDocumentation}Factory.php`
- `app/Models/{Practice,Practitioner,Patient,Consultation,ConsultationTranscript,ConsultationDocumentation}.php`
- `app/Policies/PatientPolicy.php`, `ConsultationPolicy.php`
- `app/Services/Clinical/CurrentPractitioner.php`, `ConsultationStore.php`
- `app/Http/Middleware/ClinicalContext.php`
- `app/Http/Requests/PatientRequest.php`
- `app/Http/Controllers/Clinical/PatientController.php`, `ConsultationController.php`
- `config/clinical.php`
- `lang/en/clinical.php`, `lang/fr/clinical.php`, `lang/fr/validation.php`
- `resources/views/clinical/layout.blade.php`
- `resources/views/clinical/patients/{index,form,show}.blade.php`
- `resources/views/clinical/consultations/{index,table,create,workspace,show}.blade.php`
- `resources/js/clinical-persistence.js`
- `tests/Feature/ClinicalPersistenceTest.php`
- `tests/Frontend/clinical-persistence.test.mjs`
- `docs/core-application-persistence.md`

20. **Modified**

- `routes/web.php`, `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`
- `app/Http/Controllers/ConsultationScribeController.php`
- `app/Services/Consultations/PreVisitBriefService.php` (stored-history adapter; fixture flow preserved)
- `resources/views/layouts/nutritionist.blade.php`
- `resources/views/components/consultations/workspace.blade.php`
- `resources/views/pages/previews/nutritionist.blade.php` (appointment-region marker only)
- `resources/js/consultation-scribe.js`
- `resources/css/patients.css`, `resources/css/consultations.css`
- `tests/Feature/AppointmentPreviewTest.php`, `phpunit.xml`
- `README.md`, generated `public/build` assets/manifest

## Verification

21. **MySQL/build:** Created the previously absent local development database, ran `php artisan migrate`, then the development seeder. Migration status is Ran; a repeated migrate reports nothing to migrate. The host's default nontransactional table engine caused the initial migration failure; the migration now explicitly selects InnoDB. Only the incomplete table and fictional seed created during that failed attempt were removed; no pre-existing user database/data was reset. Final `npm run build` passes. No new package was installed.
22. **PHP:** Final `php artisan test --compact`: **144 passed, 2,947 assertions, zero failures**. Focused persistence suite: 19 passed / 145 assertions. Coverage includes CRUD/validation/search/filter/pagination/archive, FR/EN, cross-practice routes and composite foreign keys, explicit start/save/complete, one-to-one/retry behavior, reopening, review/schema guards, transcript-only saves, review invalidation, rollback, production fail-closed behavior, and HTTP-faked STT/documentation. Test DB settings are forced to isolated SQLite `:memory:`; development MySQL is never refreshed by tests.
23. **Frontend:** **77 passed, zero failures** using `node --test tests/Frontend/*.test.mjs`. The new tests exercise explicit CSRF save transport, validation/network failure without retries or payload mutation, and transcript-only saves excluding unavailable documentation. Existing recorder, review, plan, engagement, letters and literacy tests continue to pass.
24. **Real Chrome/MySQL:** Created Alex Persistence Fictional; found it in the directory; filtered it by prefix; opened and edited its phone; confirmed the edit. Started a consultation, loaded controlled fictional content without a paid call, edited its summary, verified unreviewed Save Draft is rejected, reviewed 19 sections, and saved. Reload restored transcript, edited summary and 19/19 state. Opened saved record, explicitly completed it, reloaded and confirmed Completed/read-only behavior. Verified FR→EN directory switching preserves the route and records. Archived the fictional test patient; the default directory excludes it while its archived profile retains both the completed consultation and a second intentionally started layout-verification consultation. No real patient data or paid provider request was used in this milestone.

Responsive inspection covered stored directory, form, profile, consultation directory, saved record and workspace at 1440/1024/768/390. Corrected long-name/header wrapping, overly large new-page headings and narrow tablet tables (labelled cards). No visible page-level horizontal overflow remained. Phone check focused on wrapping controls and readable transcript/note text.

25. **Limitations:** Local development only. Production auth, audit/version/amendment history, encryption/security/compliance decisions, formal consent records, multi-user editing and production hosting remain future work. No HDS/GDPR or field-encryption claim is made. The pre-existing CLI Xdebug extension-loading warning remains. Plans, letters, engagement, literacy annotations and audio are not persisted. The development resolver intentionally does not provide production access. Real microphone/provider regression was covered by the existing pipeline's HTTP-fake tests; browser persistence QA used controlled fictional content instead of another paid request.

## Run and review

Use a local MySQL development database configured in `.env` (never commit credentials). For a new setup, create that database first, then run these non-resetting commands:

```powershell
php artisan migrate
php artisan db:seed --class=DevelopmentClinicalSeeder
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

`migrate:fresh` is destructive and was not used. Do not run it against existing development/user data.

- French patients: <http://127.0.0.1:8000/fr/nutritionist/patients>
- English patients: <http://127.0.0.1:8000/en/nutritionist/patients>
- French consultations: <http://127.0.0.1:8000/fr/nutritionist/consultations>
- English consultations: <http://127.0.0.1:8000/en/nutritionist/consultations>

Final test logs: `storage/framework/testing/clinical-final-php.txt`, `clinical-focused.txt`, `clinical-frontend.txt`.

Stopped after Phase 1D.1. No later persistence milestone was started.
