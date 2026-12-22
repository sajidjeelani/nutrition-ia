# Sève POC1.1 — OpenRouter transcription comparison

## Page and scope

- French: http://127.0.0.1:8000/fr/poc/voice-patient-extraction
- English: http://127.0.0.1:8000/en/poc/voice-patient-extraction
- Existing GET/POST route names remain `poc.voice-patient.index` / `poc.voice-patient.process`.
- The existing page defaults to **Compare two models**. **Direct OpenAI** remains selectable and uses the original transcription/extraction pipeline. Existing POST clients omitting `engine` retain the original direct behavior; the UI explicitly sends `engine=compare` or `engine=direct`.
- No changes to patients, consultations, appointments, dashboard, navigation or persistence modules.

## Configuration

The actual local `.env` was not edited. Only `.env.example` was extended:

```dotenv
OPENROUTER_API_KEY=
OPENROUTER_BASE_URL=https://openrouter.ai/api/v1
OPENROUTER_TRANSCRIPTION_MODEL_A=openai/gpt-4o-transcribe
OPENROUTER_TRANSCRIPTION_MODEL_B=microsoft/mai-transcribe-2
```

Existing extraction remains direct OpenAI, with `OPENAI_API_KEY` and `OPENAI_EXTRACTION_MODEL` from POC1. Both extraction calls use the same existing `PatientExtractionService`, model, prompt, schema and PHP validation. No extraction-provider fallback is introduced.

```powershell
php artisan config:clear
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Credentials stay server-side. Do not prefix them with `VITE_` or commit real values.

## Verified OpenRouter contract

Official references reviewed on 2026-11-03:

- https://openrouter.ai/docs/guides/overview/multimodal/stt
- https://openrouter.ai/docs/api/api-reference/stt/create-transcription

Implemented JSON POST to `{configured-base-url}/audio/transcriptions`:

```json
{
  "model": "openai/gpt-4o-transcribe",
  "input_audio": { "data": "<base64 original bytes>", "format": "wav" },
  "response_format": "json"
}
```

Bearer authentication is server-side. Model B uses `microsoft/mai-transcribe-2` with identical audio bytes. No language override, prompt, provider-specific option, automatic model fallback, synthesized transcript or unsupported parameter is sent. MPEG/MPGA filename extensions are labelled MP3; bytes are unchanged. The existing validated upload formats and effective 8 MiB/PHP upload cap are retained.

## Controlled experiment

1. Validate one fictional upload and transfer acknowledgement.
2. Attempt transcription A, then B independently.
3. Display each exact raw transcript immediately.
4. Extract each successful transcript through the unchanged OpenAI extraction service.
5. Show both independent forms/warnings/missing fields, then an observation table.

At most two STT requests and two extraction requests per comparison. Exactly identical transcripts reuse **one extraction attempt** within the request, including a failed attempt, rather than retrying it. This is in-memory only. A transcription failure never prevents the other transcription attempt; an extraction failure preserves its raw transcript and the other branch. Client busy guards and a disabled upload fieldset prevent accidental double submission. Existing CSRF protection and rate limiting remain enabled. No database, localStorage, sessionStorage or experiment history is used. Audio remains temporary and is deleted by the existing finally block after both pipelines finish.

The table compares transcript, all five original extracted fields, missing fields, warnings and timings. Manual form corrections do not change the observation table. Indicators mean exact equality, difference, missing in both, or unavailable after a failure; they are not accuracy scores. No result is selected, merged or ranked. Using the same extraction settings does not make LLM inference deterministic; this limitation is explicitly stated in the UI.

## Timing metadata

All timings use server monotonic clocks and integer milliseconds. Each card reports transcription time, extraction time and active branch total (their sum). The experiment total is actual wall-clock processing time across sequential operations. The request-local extraction-reuse path measures the actual lookup time and is explicitly labelled; it does not pretend another paid inference occurred. Metadata shows OpenRouter, configured A/B models, unchanged extraction provider/model, browser-selected filename/size, format and server start timestamp. Raw request bodies, keys, headers, account details and credit balance are never displayed. Logs contain fixed safe reason/status information only.

## Files

Created:

- `app/Services/AI/OpenRouterClient.php`
- `app/Services/AI/OpenRouterTranscriptionService.php`
- `app/Services/AI/TranscriptionComparisonService.php`
- `resources/views/poc/partials/voice-comparison.blade.php`
- `lang/fr/poc_compare.php`, `lang/en/poc_compare.php`
- `tests/Feature/OpenRouterComparisonTest.php`
- `tests/Frontend/poc-comparison.test.mjs`
- This report.

Modified:

- `.env.example`, `config/voice-poc.php`
- `app/Http/Controllers/Poc/VoicePatientExtractionController.php`
- `resources/views/poc/voice-patient-extraction.blade.php`
- `resources/js/poc-voice-patient.js`, `resources/css/poc-voice-patient.css`
- `lang/fr/poc_voice.php`, `lang/en/poc_voice.php` (localized OpenRouter errors)
- Generated Vite manifest/assets.

Original `AudioTranscriptionService`, `OpenAiClient`, `PatientExtractionService`, routes and original POC tests are preserved.

## Automated verification

- POC PHP subset: **17 passed, 236 assertions** (7 new comparison tests plus all 10 original POC tests).
- Frontend suite: **29 passed** (including existing tests).
- Vite build: **passed**.
- Targeted Laravel Pint check: **passed**.
- FR/EN running-server pages: **HTTP 200**, comparison selected by default, direct option present and localized comparison markup rendered.
- Full PHP regression suite: running; final result will be recorded after completion.

HTTP fakes verify A/B model requests, bearer header, byte-identical audio, exact independent transcripts, identical extraction prompts/schema/model, differing and matching extracted values, request deduplication, partial failures in either direction, safe authentication/quota/malformed/timeout handling, timing metadata, temporary cleanup, no database queries and no key disclosure. There are no paid requests in PHPUnit.

Mocked observation example (not a live quality result): A transcript contains “1 mètre 68” and returns 168 cm; B contains “178 centimètres” and returns 178 cm. The table flags Different and does not select either. An identical-transcript case returns identical fields through one shared extraction attempt. These fixtures test plumbing, not model quality.

## Live comparison and browser status

Both configured API keys are present (values never printed). **No paid live comparison has been run.** No fictional French recordings were supplied or present in the workspace. Windows speech synthesis failed during voice discovery, so no substitute recording was generated. A request for local paths to one scripted and one natural fictional French recording is pending. Do not substitute silent test WAVs or mocked transcripts for quality evidence.

Consequently, real A/B raw transcripts, extracted fields and latency observations are **not available**; there is no basis to judge quality or declare a winner. No live provider authentication/quota/model error has been observed in this milestone. The provider errors described above were tested using HTTP fakes.

Browser tab access host is unavailable; native Chrome inspection remains to be attempted. No responsive or end-to-end browser success is claimed at this point.

Deliberate limitations: one file per request, two configured STT models only, sequential calls, no automatic retries, same direct OpenAI extraction service, no recording/history/persistence/integrations. Long requests require web/proxy timeouts accommodating up to four 90-second provider requests. The POC remains for fictional data in a controlled test environment.
