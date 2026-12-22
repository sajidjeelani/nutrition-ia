# POC1.1 — Transcription failure diagnosis and correction

## Observed evidence

The old OpenRouter service caught every Laravel `ConnectionException` and changed it into `router_timeout`. That exception also covers connection refusals, DNS and TLS failures; elapsed milliseconds were not evidence of a real timeout.

A safe diagnostic made the same client call to `GET https://openrouter.ai/api/v1/key`. No account response or credentials were printed:

| Execution context | HTTP status | Transport result | Measured latency |
| --- | --- | --- | --- |
| Restricted execution | no HTTP response | cURL 7, connection failed | 52 ms |
| Approved execution outside sandbox | 200 | connection established | 928 ms |

An earlier restricted probe also failed before HTTP after 150 ms. The configured CA file exists and is readable. TLS verification remains enabled.

This **reproduces an immediate process-level network restriction and confirms the misleading error mapping**. It is not evidence of an OpenRouter HTTP 400/401/429 response or an STT model error. The original user-uploaded WAV was not attached (the attachment contains instructions only) and no WAV exists in the project. Its local path has been requested. The exact uploaded-file A/B test is therefore still pending; do not claim live transcription success.

Laravel has been started at http://127.0.0.1:8000 outside the restricted sandbox, bound to loopback only, so its requests can use the working network context. No PHP ini, credential, TLS, firewall or security setting was changed. After this process ends, start `php artisan serve --host=127.0.0.1 --port=8000` in your normal local terminal rather than in a network-restricted process.

## Request contract

Rechecked the [official OpenRouter STT reference](https://openrouter.ai/docs/api/api-reference/stt/create-transcription). The implementation remains JSON POST to the configured base URL plus `/audio/transcriptions`, with a bearer token, `model`, `input_audio.data` (base64 of unchanged file bytes, without data-URI prefix), `input_audio.format` (`wav` for WAV), and `response_format=json`. `text` is read from the response root. Multipart was not substituted.

Existing HTTP-fake tests assert the exact URL, same bytes for both models, WAV format, allowed request keys and authentication header. Added validation rejects non-HTTPS/malformed URLs, embedded user info, query/fragment suffixes and duplicate `/api/v1` prefixes before sending credentials.

## Safe diagnostics and classification

Added `OpenRouterDiagnostics` and a safe diagnostics payload to `AiPipelineException`. Logs/UI can contain only model, HTTP status (null when absent), allowlisted provider code/type, a fixed reason category, a validated `gen-...` generation ID, and numeric cURL errno when available. Provider messages are inspected only to map recognized invalid-audio wording into a fixed category; they are never retained or forwarded. Unknown arbitrary strings in code/type/ID fields are discarded. No key, authorization header, base64, raw request body, transcript or provider message is logged.

Distinct classifications:

- 401 authentication; 403 forbidden/model access.
- 402 quota; 429 rate limit.
- 400/422 invalid request; recognized invalid-audio format shown separately.
- 404 model unavailable; 500/502/503/529 provider unavailable.
- 408/504/524 upstream-reported timeout, with actual HTTP status.
- Local cURL 28 or a typed Guzzle timeout: real transport timeout.
- cURL 5/6: DNS; cURL 7: connection failure; TLS-related cURL codes: TLS failure.
- HTTP 2xx with an empty transcript: empty transcript; malformed/missing/oversize text: invalid response.

The POC message now includes a real HTTP status where received. Transport failures explicitly say no HTTP response. Per-branch cards show STT HTTP status, safe diagnostics, and actual numeric `usage.cost` returned on successful STT responses; absent cost remains “not returned”. No estimate is substituted. Partial success still preserves the other branch. No automatic retries or extra model calls were added.

## Progress correction

Comparison progress no longer assumes all stages succeeded merely because the failure table was rendered. Supported text-labelled states are pending, active, completed, partial, failed and not run.

- Both STT branches fail: received completed; transcription failed; extraction not run; preparing completed because a failure report was intentionally rendered.
- One successful full branch: transcription and extraction partial.
- Both STT succeed but both extractions fail: transcription completed, extraction failed.
- Both complete: all stages completed.

Failure/partial summaries are explicit; no full-success wording or all-green workflow is shown for two failed branches. Existing direct OpenAI progress and extraction behavior remain available.

## Single-model development diagnostic

```powershell
php artisan poc:diagnose-transcription "C:\path\fictional.wav" --model=a --fictional --extract
php artisan poc:diagnose-transcription "C:\path\fictional.wav" --model=b --fictional --extract
```

Run each command once for the supplied fictional recording, in the normal local terminal with outbound network access. The command accepts only local/testing environments, requires fictional-data acknowledgement, validates WAV type/size and allows only configured model IDs/slots. Each invocation performs exactly one STT attempt, plus the unchanged extraction service only when `--extract` is specified and STT succeeds. It outputs safe status/category/code/ID, measured latency, the raw fictional transcript and reported cost if successful. It never copies, deletes or persists the caller-owned input. There is no web diagnostic endpoint. The temporary connectivity probe was removed after collecting evidence.

## Actual Model A/B results

| Observation | Model A: openai/gpt-4o-transcribe | Model B: microsoft/mai-transcribe-2 |
| --- | --- | --- |
| Live STT HTTP status | Not run: WAV path needed | Not run: WAV path needed |
| Provider STT error | Not observed in a new paid STT request | Not observed in a new paid STT request |
| Raw transcript | Unavailable | Unavailable |
| Extraction fields | Unavailable | Unavailable |
| STT/extraction latency | Unavailable | Unavailable |
| OpenRouter reported cost | Unavailable | Unavailable |

The 52/928 ms timings above are **connectivity probe timings**, not transcription measurements. No patient values have been hard-coded and no model is declared successful or preferred.

## Files changed

Created:

- `app/Services/AI/OpenRouterDiagnostics.php`
- `app/Console/Commands/DiagnoseTranscription.php`
- `tests/Feature/OpenRouterDiagnosticsTest.php`
- This report.

Modified:

- `app/Services/AI/AiPipelineException.php`
- `app/Services/AI/OpenRouterClient.php`
- `app/Services/AI/OpenRouterTranscriptionService.php`
- `app/Services/AI/TranscriptionComparisonService.php`
- `app/Http/Controllers/Poc/VoicePatientExtractionController.php`
- `resources/js/poc-voice-patient.js`, `resources/css/poc-voice-patient.css`
- `resources/views/poc/partials/voice-comparison.blade.php`
- `lang/fr/poc_voice.php`, `lang/en/poc_voice.php`
- `lang/fr/poc_compare.php`, `lang/en/poc_compare.php`
- `tests/Frontend/poc-comparison.test.mjs`
- Generated Vite assets/manifest.

The existing OpenAI transcription/extraction services, real local `.env`, patients, consultation assistant, dashboard and appointments were not modified.

## Verification

- POC regression subset: **23 PHP tests passed**, initially 339 assertions. The subsequently expanded transport-only subset passes **6 tests / 105 assertions**, adding coverage for typed timeouts without inventing a cURL code.
- Frontend: **30 tests passed**, including both-failed, partial, extraction-failed and success progress states.
- Full PHP suite: **60 passed, 1 failed**, 61 cases, 2045 assertions in that run. The sole failure is the previously reported unrelated `AppointmentPreviewTest::test_patient_and_consultation_connections_and_dashboard_use_shared_records` assertion against the practitioner name in the dashboard. No new POC failures.
- Vite build: passed.
- Targeted Laravel Pint: passed.
- Running French POC page: HTTP 200; safe diagnostic markup and localized “not run” state labels present.
- PHP still prints the pre-existing incompatible Xdebug DLL warning; no host configuration was changed.

Live STT/extraction and visual browser verification are not claimed. The remaining required input is the local path to the supplied fictional WAV.
