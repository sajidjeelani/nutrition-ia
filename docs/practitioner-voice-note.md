# Practitioner voice-note experience

The main localized routes now show a simple upload → transcript → editable patient report. This supersedes the technical main-page presentation described in earlier POC reports.

## Routes and startup

- `/fr/poc/voice-patient-extraction`
- `/en/poc/voice-patient-extraction`
- Main POST: `/{locale}/poc/voice-patient-extraction/analyze` (named `poc.voice-patient.analyze`, CSRF protected, 5 requests/minute).
- Internal Lab: `/{locale}/poc/voice-patient-extraction/lab` (named `poc.voice-patient.lab`). Lab GET and legacy technical POST return 404 outside local/testing environments. No Lab link appears on the practitioner page. This is an environment guard, not a new authentication system.

From a normal network-enabled Windows terminal:

```powershell
php artisan config:clear
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Use only one development listener on the chosen port. The application cannot bypass host restrictions. TLS, firewall and security settings remain unchanged. No real `.env` credentials were changed.

For isolated QA in this task, a network-enabled loopback server was started on port **8001**, avoiding the earlier duplicate listeners on port 8000. The currently tested URLs are:

- http://127.0.0.1:8001/fr/poc/voice-patient-extraction
- http://127.0.0.1:8001/en/poc/voice-patient-extraction

## Server-side configuration and data handling

`config/voice-poc.php` centralizes `POC_PRIMARY_TRANSCRIPTION_PROVIDER` (default `openrouter`) and `POC_PRIMARY_TRANSCRIPTION_MODEL` (default `microsoft/mai-transcribe-2`). The model/provider are never sent in practitioner view configuration or response metadata. `openai` is also supported through the existing direct transcription service; set a compatible primary model when selecting it.

One transcription request runs, followed by the shared `PatientExtractionService`. The practitioner requests its strict seven-field schema: first/last name, age, height, weight, chief complaint and symptom duration. The additional reported fields are explicitly patient-stated information only. Instructions prohibit diagnosis, causal inference and invented symptoms/durations; absent or uncertain fields remain null. PHP validates shape, types, lengths and numeric bounds. The Lab and diagnostic command retain their original five-field schema through the same service's default mode.

Only the exact transcript, seven whitelisted fields and a review flag are returned on success. Technical errors/diagnostics stay server-side; the practitioner sees fixed localized messages. No upstream error body, model ID, API cost, timings or JSON diagnostics are displayed. Existing safe diagnostics do not log audio or transcripts.

Fields are editable locally. Analyze Another Voice Note clears file, consent, transcript, fields, notices and browser references. There are no save calls, database operations or browser storage. Temporary uploads are explicitly deleted on success, validation and error paths. Extraction requests retain `store: false`. Provider retention policies are outside this local persistence behavior.

## Verification

- `npm run build`: passed.
- `node --test tests/Frontend/*.test.mjs`: **35 passed**.
- Focused POC PHP suite: **32 passed, 528 assertions**.
- Full `php artisan test --compact`: **69 passed, 1 existing unrelated failure**, 2234 assertions. The unchanged `AppointmentPreviewTest::test_patient_and_consultation_connections_and_dashboard_use_shared_records` rejects the practitioner name Camille Bernard in the dashboard header.
- Tests cover a single configured STT request, shared strict schema, seven-field response, null reported values, no diagnosis field, conservative instructions, exact transcript preservation, safe errors, temporary cleanup, no database calls, local-only Lab access, both locales, direct-provider regression and legacy Lab behavior.
- Frontend checks cover file validation, report validation, editable values, complete reset, no persistence, text-only rendering and finite cancellation. Automated API tests use HTTP fakes, with stray requests prevented.

### Real Chrome tests (3 November 2026)

Computer Use submitted the supplied fictional files through the actual practitioner form against the network-enabled server on port 8001. These observations came from live responses, not injected fixtures or prior comparison results:

| Sample | Observed patient information | Patient-reported information |
| --- | --- | --- |
| `seve_poc_english_sore_throat.mp3` | John / Smith / 35 years / 178 cm / 76 kg | sore throat / one week |
| `seve_poc_french_scripted.wav` | Camille / Martin / 32 years / 168 cm / 64 kg | Both blank, with Non détecté placeholders and a missing-information notice |

Both transcripts were visible without technical panels. No diagnosis was shown. The English first name was manually changed to Jonathan; the transcript stayed unchanged. Analyze Another Voice Note reset the English report and edits, and separately reset the French report. Clicking FR preserved the current POC page and loaded translated labels. Consent validation was observed in both languages before submission. Only two actual analysis requests were submitted, one per sample; no automatic retry is implemented.

Chrome's responsive toolbar was set to **390px**. The English report showed vertically stacked fields and a wrapped transcript. The French upload page showed a fitting upload zone, wrapping consent and full-width action. No horizontal scrolling or clipped technical content was observed. Desktop report and upload layouts were also visually inspected. A scoped title-width override and brand-link styling corrected inherited wrapping/underlining found during inspection. Device emulation and DevTools were closed afterwards.

No unrelated Sève module was changed. The existing Xdebug DLL warning remains an environment issue and did not stop Laravel, builds or tests.

## Changed files

Created:

- `app/Http/Controllers/Poc/PractitionerVoiceController.php`
- `resources/views/poc/voice-lab.blade.php` (preserved technical interface)
- `resources/css/voice-note.css`
- `resources/js/voice-note.js`
- `lang/fr/voice_note.php`, `lang/en/voice_note.php`
- `tests/Feature/PractitionerVoiceTest.php`
- `tests/Frontend/voice-note.test.mjs`
- This report.

Modified:

- `resources/views/poc/voice-patient-extraction.blade.php`
- `app/Http/Controllers/Poc/VoicePatientExtractionController.php` (Lab view and environment guard)
- `app/Services/AI/PatientExtractionService.php` (optional conservative reported-information schema)
- `app/Services/AI/AudioTranscriptionService.php` (configured model override)
- `config/voice-poc.php`, `.env.example`
- `routes/web.php`, `vite.config.js`
- `tests/Feature/VoicePatientPocTest.php`, `OpenRouterComparisonTest.php`, `VoicePatientWebDemoTest.php` (technical page assertions follow the Lab)
- `tests/Frontend/poc-voice-patient.test.mjs` (Lab template assertion)
- Generated Vite assets and manifest.
