# POC1.1 — Client browser demonstration

## Ready-to-open pages

- http://127.0.0.1:8000/fr/poc/voice-patient-extraction
- http://127.0.0.1:8000/en/poc/voice-patient-extraction

The client only needs the browser after the developer starts Laravel. Compare two models remains selected by default; Direct OpenAI remains available.

## Developer startup — local POC only

Start Laravel from the user's normal Windows terminal with outbound Internet connectivity:

```powershell
php artisan config:clear
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

The application cannot overcome host/sandbox network restrictions. Do not disable TLS, certificate validation, firewall or security settings. A loopback-only demo server was started outside the restricted execution context during this task. The real local `.env` was not edited. Browser requests still require the configured server-side OpenRouter and OpenAI credentials.

Optional bounded provider timeout settings (documented in `.env.example`):

```dotenv
POC_AI_CONNECT_TIMEOUT=10
POC_AI_REQUEST_TIMEOUT=90
```

Connect timeout is clamped to 3–30 seconds, request timeout to 10–180 seconds. PHP's request limit is derived from the number of possible provider calls plus 30 seconds. The browser wait limit allows four provider request timeouts plus 60 seconds and aborts locally at that limit. There is no automatic retry. A browser abort does not guarantee an in-flight provider operation has stopped.

## Reliable browser transport

The upload form submits a single CSRF-protected AJAX request to the existing POST route with `response_mode=json` and the selected engine. The controller calls the same existing PHP services directly:

- `OpenRouterClient`
- `OpenRouterTranscriptionService`
- `PatientExtractionService`

The browser controller and diagnostic command remain orchestration layers over these shared services. No subprocess, Artisan shell invocation, mock fallback or separate HTTP implementation was added.

The browser waits with one spinner and a clear message that results arrive after processing finishes. It does not claim intermediate live progress or invent percentages. After the ordinary JSON response arrives, actual completed server observations are rendered together. Branch errors remain independent, including both-failed and partial-result cases. Legacy NDJSON transport remains available for existing consumers; the client presentation no longer depends on it. Its UTF-8/chunk/final-line tests remain intact.

Response handling checks for JSON and a complete terminal result before rendering. Network loss, malformed/incomplete JSON, HTTP validation/CSRF/rate-limit errors, provider errors and bounded client timeouts use safe localized messages. Buttons are disabled while processing; requests are never automatically retried.

## Presentation changes

- Added a compact “Voice note → Two AI transcriptions → Patient information → Comparison” flow using existing Sève styling.
- Added a useful initial empty state. Independent results and the comparison table stay hidden until real observations arrive.
- Both raw transcripts remain visible by default.
- Each branch keeps HTTP status, STT/extraction latency, reported STT cost, editable patient fields, missing fields, warnings and safe diagnostics.
- Added a summary immediately before the technical table: number of models tested and detected field count per branch.
- Discrepancies, missing values, warnings and branch failures trigger “Results require review”; zero extractions has its own failure summary.
- A field-detection count is explicitly not an accuracy score or ranking. Nothing is merged, selected or declared the winner.
- Final progress states preserve failed, partial and not-run stages. Rendering a failure response does not turn the entire pipeline green.
- Reload starts a new blank presentation. No database, localStorage, sessionStorage or patient persistence is used.

The user's supplied successful CLI observations are **not** embedded in application code or browser responses. Every new upload calls the real services. Test fixtures use different fictional values to verify that application results are not hard-coded to Camille Martin.

## Automated and HTTP verification

- `npm run build`: passed.
- POC PHP subset: **27 passed, 445 assertions** (includes original direct mode, comparison, diagnostics and new JSON web tests).
- `node --test tests/Frontend/*.test.mjs`: **32 passed**.
- Full `php artisan test --compact`: **64 passed, 1 previously reported unrelated failure**, 65 cases. Failing test: `AppointmentPreviewTest::test_patient_and_consultation_connections_and_dashboard_use_shared_records`; its broad dashboard assertion rejects the practitioner label “Camille Bernard”. No appointment/dashboard implementation or test was changed.
- FR and EN running-server pages: HTTP 200, initial empty state and summary markup present, bounded timeout configuration present.
- New HTTP-faked JSON tests verify exact shared-service endpoint contracts, independent transcripts, populated fields, safe errors, real-shaped cost/latency metadata, partial/both failures, direct mode, no database calls, no key disclosure and temporary audio cleanup.
- Frontend tests verify field-detection counting, review notices, valid/invalid JSON event envelopes, failed/partial progress, native fetch cancellation cleanup and absence of known sample values in application JavaScript.

No paid API requests are made by PHPUnit or frontend tests.

## Live browser status

A real native Chrome browser submission was performed on 3 November 2026 using `C:\Users\MT\Downloads\seve_poc_french_scripted.wav` (355134 bytes), Compare selected, fictional-data acknowledgement checked, and Analyze clicked once. No scripted/faked result was injected.

The upload reached Laravel and the ordinary JSON response rendered correctly. Both OpenRouter branches failed before receiving any HTTP response: safe diagnostics reported `connection_failed`, cURL errno 7. Model A measured 91 ms, Model B 10 ms, total 103 ms. No transcript, extraction, provider cost or successful patient form was obtained. The browser correctly displayed failed transcription, extraction not run, a zero-field summary, and independent safe errors. **Live successful A/B transcription and populated forms remain unverified in this browser environment.** Earlier successful CLI results are not claimed as browser results.

Reload was observed to clear the selected file and comparison results. The English URL was opened separately and its translated flow, consent, controls and empty state rendered. Desktop screenshots showed the upload and empty-state layout without page-level horizontal overflow. Mobile visual inspection and editing a successful populated form remain manual checks.

Process inspection found two PHP listeners reporting `127.0.0.1:8000` (PIDs 11928 and 8748 at inspection time), as well as several stale Artisan/server processes. Therefore starting another server outside the restricted context did not establish that the browser reached that server. The listener issue is not proof of the exact outbound failure cause; it is an environment ambiguity to remove before presentation.

Before presenting, stop the existing Sève development servers using Ctrl+C in their terminals, then start **one** Laravel server from the normal network-enabled Windows terminal using the startup command above. Confirm the terminal reports port 8000 and follow the checklist below. Do not weaken network/TLS protections. No additional paid browser submissions were attempted after the failed connection test.

## Client demonstration checklist

With Laravel running in the normal network-enabled terminal:

1. Open http://127.0.0.1:8000/fr/poc/voice-patient-extraction.
2. Confirm **Comparer deux modèles** is selected.
3. Click the upload zone and choose `C:\Users\MT\Downloads\seve_poc_french_scripted.wav`.
4. Tick the fictional-data/transfer acknowledgement.
5. Click **Analyser la note vocale** once.
6. Wait for the real server response; the button stays disabled while waiting.
7. Inspect Model A and Model B raw transcripts separately. Both should be visible without opening an accordion.
8. Inspect each branch's populated, editable form. For this known fictional sample only, expected target values are Camille / Martin / 32 / 168 cm / 64 kg; these are expectations, not guaranteed or hard-coded responses.
9. Check HTTP status, reported STT cost and measured STT/extraction latency. Missing provider cost must say “not returned”.
10. Read the field-detection summary and comparison table. Counts do not establish accuracy; review differences without selecting a winner.
11. Change a form field manually; confirm there is no save operation and the original observation table remains independent of manual edits.
12. Reload the page: results/forms reset, no patient has been persisted.
13. Switch to EN and confirm the same isolated page and translated labels appear.

If an API branch fails, inspect its safe diagnostic. The other branch should remain visible. Network restrictions must be fixed in the host execution environment; the UI cannot bypass them.

## Files changed

Created:

- `tests/Feature/VoicePatientWebDemoTest.php`
- This report.

Modified:

- `app/Http/Controllers/Poc/VoicePatientExtractionController.php` — shared runner, ordinary JSON option, finite execution limit.
- `config/voice-poc.php`, `.env.example` — bounded configurable provider timeouts.
- `resources/js/poc-voice-patient.js` — JSON fetch, finite wait, result validation, summary/empty/waiting handling.
- `resources/views/poc/voice-patient-extraction.blade.php` — flow, waiting state, empty state.
- `resources/views/poc/partials/voice-comparison.blade.php` — field-detection summary.
- `resources/css/poc-voice-patient.css` — scoped presentation styles.
- `lang/fr/poc_compare.php`, `lang/en/poc_compare.php` — localized presentation/status/error copy.
- `tests/Frontend/poc-comparison.test.mjs` — summary and JSON transport regression tests.
- Generated Vite assets and manifest.

OpenRouter HTTP behavior and the proven extraction service/model/prompt/schema were not changed. Patients, consultation assistant, appointments, dashboard and other Sève modules were not modified.
