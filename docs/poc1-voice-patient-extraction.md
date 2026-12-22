# POC1 — Voice note to patient form

## Open the experiment

- http://127.0.0.1:8000/fr/poc/voice-patient-extraction
- http://127.0.0.1:8000/en/poc/voice-patient-extraction
- GET name: `poc.voice-patient.index`
- POST `/{locale}/poc/voice-patient-extraction/process`, name: `poc.voice-patient.process`

Direct URL access only. No sidebar addition, patient CRUD integration, database writes, migrations, live microphone capture, or consultation changes.

## Configuration and startup

Add these values to your **local** `.env` (never paste the key into browser code or commit it):

```dotenv
OPENAI_API_KEY=your-own-project-key
OPENAI_TRANSCRIPTION_MODEL=gpt-4o-transcribe
OPENAI_EXTRACTION_MODEL=gpt-6-luna
```

```powershell
php artisan config:clear
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

The `.env` was not changed. This implementation always uses the real API; no mock UI mode or fallback simulation exists. PHPUnit uses HTTP fakes only.

## Verified API contracts

Official documentation reviewed on 2026-11-03:

- [File transcription](https://developers.openai.com/api/docs/guides/speech-to-text): multipart POST `https://api.openai.com/v1/audio/transcriptions`, `file`, configurable `model`, `response_format=json`; no forced language.
- [Structured outputs](https://developers.openai.com/api/docs/guides/structured-outputs): POST `https://api.openai.com/v1/responses`, `text.format.type=json_schema`, `strict=true`, all properties required, nullable missing values, `additionalProperties=false`.
- [GPT-6 Luna](https://developers.openai.com/api/docs/models/gpt-6-luna): Responses API and structured output support.

The requested `gpt-4o-transcribe` default is currently a compatibility model. The official transcription guide announces shutdown on 2027-02-26; the model is deliberately configurable for subsequent comparison/migration. Account/model access still needs a live test.

## Pipeline and retention

The upload endpoint validates the file extension, server-detected MIME type, size, and fictional-data acknowledgement. Allowed extensions: MP3, MP4, MPEG, MPGA, M4A, WAV, WEBM. The application cap is **8 MiB**; the displayed/enforced limit also accounts for PHP `upload_max_filesize` and `post_max_size`. The running server currently accepts the full **8192 KiB** cap; another PHP configuration can impose a lower limit. Increase PHP limits separately if necessary; no PHP configuration was changed.

The controller sends truthful newline-delimited JSON events in one CSRF-protected, rate-limited POST (5 requests/minute per IP). Stages: received, transcribing, extracting, preparing. There are no progress percentages, polling endpoints, queues, automatic retries, or retained job IDs. Reverse proxies can buffer streaming events; total request time can approach 180 seconds, so deployment proxy limits must accommodate that.

Only the PHP upload temporary file is used. It is streamed with a neutral filename to OpenAI, closed, then explicitly deleted in the pipeline `finally` block (also deleted if configuration is missing); PHP owns normal validation-failure cleanup. It is never placed in public or patient storage. Transcript and extraction data remain in the HTTP response/browser memory. No localStorage/sessionStorage or application database storage is used. OpenAI Responses requests specify `store=false`; this does not promise zero provider retention or any healthcare compliance certification.

The original transcription is preserved exactly, displayed with textContent, and remains visible if extraction fails. The extraction service receives text only. Model output is checked in PHP. Broad technical bounds: age 0–130 inclusive; height 20–300 cm; weight 0.2–700 kg. These are not clinical rules. Inconsistent or out-of-bounds values become null with review warnings; missing fields are recomputed. Age, height and weight remain numeric; names are limited to 100 characters. Users can edit all five form fields, but there is no save action.

Audio filename/size, model names, actual server timings, raw transcript, validated structured output, warnings and editable form are presented separately. No patient is created.

Errors cover upload/type/size/consent, missing key, provider authentication/access, rate limits/quota, transport timeouts, empty/oversize transcripts, refusals, incomplete/malformed extraction and unexpected failures. Upstream bodies, credentials and transcript/audio contents are not logged. Logs include fixed stage/reason/status codes or exception class only. Errors after streaming starts use an `error` event within HTTP 200; validation/configuration errors use HTTP 422/503 before streaming. CSRF/oversize/throttle failures are translated by the frontend.

## Files created

- `config/voice-poc.php`
- `app/Services/AI/AiPipelineException.php`
- `app/Services/AI/OpenAiClient.php`
- `app/Services/AI/AudioTranscriptionService.php`
- `app/Services/AI/PatientExtractionService.php`
- `app/Http/Controllers/Poc/VoicePatientExtractionController.php`
- `resources/views/poc/voice-patient-extraction.blade.php`
- `resources/css/poc-voice-patient.css`
- `resources/js/poc-voice-patient.js`
- `lang/fr/poc_voice.php`, `lang/en/poc_voice.php`
- `tests/Feature/VoicePatientPocTest.php`
- `tests/Frontend/poc-voice-patient.test.mjs`
- This report.

## Files modified

- `.env.example`: credential placeholders and model defaults only.
- `routes/web.php`: two isolated localized POC routes.
- `vite.config.js`: isolated CSS/JS entry points.
- `public/build/manifest.json` and generated build assets: Vite output.

Existing patient, consultation, dashboard and appointment implementation files were not modified for POC1.

## Verification

- `npm run build`: passed.
- `php artisan test --compact --filter=VoicePatientPocTest`: **10 passed, 130 assertions**.
- `node --test tests/Frontend/*.test.mjs`: **27 passed**.
- Full `php artisan test --compact`: **47 passed, 1 failed, 1836 assertions**. The unrelated pre-existing `AppointmentPreviewTest::test_patient_and_consultation_connections_and_dashboard_use_shared_records` rejects “Camille Bernard” across the entire dashboard; the name also appears in the practitioner profile label. No POC code changes that fixture/header/test.
- Targeted Laravel Pint formatting check: **passed** on new PHP code; no unrelated formatting.
- Running server: **FR and EN GET 200**, valid upload with missing API key **503** with the correct localized message, spoofed WAV content **422**, and a POST without CSRF token **419**. The running server reports an **8192 KiB** upload limit. The page has no-store headers. Both locale pages preserve FR/EN switch links and do not expose the configured test key.
- CSRF rejection tested outside Laravel's usual unit-test bypass; missing token returns 419. No CSRF exemptions added.
- HTTP-faked French case maps Camille / Martin / 32 / 168 / 64.
- HTTP-faked English case maps John / Smith / 41 / 180 / 82.
- Missing/ambiguous values, sanity bounds, safe provider errors, temporary-file deletion, model configuration and zero database calls tested.
- Frontend tests cover upload checks, UTF-8 stream chunk decoding, malformed streams and no client persistence/raw HTML rendering.

**Live speech recognition/extraction quality has not been evaluated:** there is no configured OpenAI API key. The automated WAV fixture is a tiny synthetic container for upload validation, not a speech-quality test. Real FR/EN audio samples must be supplied and tested after configuring a key. Do not interpret mocked French/English mappings as evidence of model accuracy.

Browser QA: the browser tab host was unavailable. Native Chrome was reachable, but concurrent user input/tab changes interrupted navigation before the POC page was opened. UI automation was stopped to avoid interfering with the user. **Visual/responsive and end-to-end browser checks remain unverified.** No success is inferred from HTTP tests alone.

Existing environment warning: PHP tries loading an incompatible Xdebug DLL. PHP/Laravel and tests still run; the host PHP configuration was left unchanged.

## Manual quality check after adding a key

Use fictional recordings only, acknowledge transfer to OpenAI, and compare transcript versus extracted fields separately:

1. French: “Bonjour, je m'appelle Camille Martin. J'ai 32 ans. Je mesure 1 mètre 68 et je pèse 64 kilos.” Expected Camille / Martin / 32 / 168 / 64.
2. English: “My name is John Smith. I'm 41 years old, 180 centimeters tall and weigh 82 kilograms.” Expected John / Smith / 41 / 180 / 82.
3. Missing values: “Bonjour, je m'appelle Léa Martin et j'ai 27 ans.” Height/weight must remain blank, with “Not detected” labels.
4. Ambiguous or conflicting measurements: ensure uncertain fields remain blank with warnings.
5. Edit form values, then reload: no patient/result should persist. Check narrow-screen upload controls, warnings, transcript wrapping, editable fields and FR/EN navigation.

This is an unauthenticated technical experiment intended for a controlled local environment, not a production healthcare feature. No claims of GDPR/HDS/CNIL certification are made.
