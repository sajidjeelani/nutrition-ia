# Phase 1C.2B — Live consultation scribe

Implementation report, 5 November 2026. This upgrades the existing consultation workspace; it does not add clinical persistence, meal-plan generation or streaming transcription.

## Routes and startup

Existing entry points remain:

- `/{locale}/previews/nutritionist/consultations/create?patient=lea-martin`
- `/{locale}/previews/nutritionist/consultations/lea-martin-1/workspace`
- Existing fixture show/review routes remain fixture previews. The newly captured draft is reviewed **inside the workspace**, not transferred to the old fixture review page.
- Patient-profile consultation links retain their selected fictional patient.
- Existing `/{locale}/poc/voice-patient-extraction` and local Lab remain intact.

New CSRF-protected, throttled POST routes:

- `/{locale}/previews/nutritionist/consultations/{fixture}/analyze` — `preview.consultations.analyze`: upload, one transcription, documentation.
- `/{locale}/previews/nutritionist/consultations/{fixture}/document` — `preview.consultations.document`: manual documentation-only retry using an already returned transcript.

A normal network-enabled local terminal can start the application:

```powershell
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

An isolated loopback server was started outside the restricted execution context on **8001** for this task. Both FR/EN workspaces and both voice-note POC pages return HTTP 200 there. No TLS, firewall or security controls were weakened. Actual `.env` credentials were not edited.

- http://127.0.0.1:8001/fr/previews/nutritionist/consultations/lea-martin-1/workspace
- http://127.0.0.1:8001/en/previews/nutritionist/consultations/lea-martin-1/workspace

## Recording flow and consent

Record Consultation is the default. Dictate After Consultation uses the same native capture engine; Upload Voice Note is secondary. Patient context and local preparation remain in the established studio.

The browser requests microphone permission **only after Record is pressed**, with both patient consent and fictional-data acknowledgements checked. These are development controls, not legal consent records. Start, Pause, Resume and Stop operate on native MediaRecorder. Pausing also disables the microphone tracks; resuming re-enables them. Consent withdrawal pauses capture, blocks resume until reconfirmed and cancels pending permission capture. Stop remains available to release a paused microphone without triggering analysis when consent is absent.

The timer measures active capture time. The meter samples real microphone amplitude when AudioContext is available; no synthetic waveform or invented progress is shown. Permission denial, missing devices, unsupported formats, microphone interruption, empty capture, file size and duration limits have localized states.

Capture tries `audio/webm;codecs=opus`, then `audio/webm`, then `audio/mp4` using runtime `isTypeSupported`. The emitted Blob becomes a neutral `consultation.webm` or `consultation.m4a` File using the recorder's actual container MIME. A 32 kbps audio bitrate is requested; browsers may choose a different effective rate. The existing configured upload extensions/MIMEs and effective PHP/config upload limit apply. `POC_MAX_RECORDING_SECONDS` defaults to 1800 active seconds, clamped to 60–3600. Size/duration interruption retains capture for inspection without automatic analysis. See [MediaRecorder](https://developer.mozilla.org/en-US/docs/Web/API/MediaRecorder) and [runtime MIME support](https://developer.mozilla.org/en-US/docs/Web/API/MediaRecorder/isTypeSupported_static); API availability is not a claim that every browser was tested.

Normal Stop assembles the Blob, releases tracks and submits one request. There is no automatic paid retry. On failure, audio remains only in current-page memory and can be played back. If a transcript already exists, Retry Analysis calls only the documentation endpoint. Discard releases Blob URLs, audio/transcript/draft references, edits and review state; consent is reset. Pagehide stops tracks, aborts the browser request and clears memory references. Reload loses all temporary work. Abort cannot guarantee an upstream operation already received by the server stops or becomes unbillable.

## Shared AI services and schema

`PrimaryTranscriptionService` now provides the same configured transcription entry point to both the existing practitioner voice-note POC and the consultation controller. It calls the existing `OpenRouterTranscriptionService` or direct `AudioTranscriptionService`. Provider/model remain centralized in `voice-poc.php` via `POC_PRIMARY_TRANSCRIPTION_PROVIDER` and `POC_PRIMARY_TRANSCRIPTION_MODEL`; no provider/model selector appears in the workspace.

The separate `ConsultationDocumentationService` uses the existing OpenAiClient and configured extraction model with strict JSON Schema and `store: false`. PatientExtractionService remains the small patient-info service.

Every structured-note section permits null:

- consultation_summary, reason_for_visit, patient_reported_concerns
- diet_history, dietary_patterns, food_preferences
- allergies_and_intolerances, anthropometrics, relevant_measurements
- physical_activity, nutrition_goals, reported_challenges
- topics_discussed, recommendations_discussed, agreed_actions
- monitoring_items, follow_up, next_appointment_notes
- uncertain_or_missing_information

The response also contains SOAP (subjective, objective, assessment, plan), ADIME (assessment, diagnosis, intervention, monitoring_evaluation) and nullable pes_statement. Nested shapes, exact keys, string/null types and maximum section lengths are validated in PHP.

Evidence is limited to the transcript, displayed fictional patient context explicitly included by its checkbox, and practitioner preparation text. Server-selected context contains name, fictional goals, qualified allergy information, previous visit and prior-plan summary; email/telephone and other profile details are excluded. The checkbox can omit it. Spoken identity discrepancies must be documented, not silently merged. Historical information must be differentiated from current conversation.

Instructions prohibit invented clinical facts, diagnoses, foods, plans, recommendations and treatment decisions. Recommendations/actions must have been discussed, rather than generated as clinical advice. Unsupported sections stay blank. Diagnosis-related SOAP/ADIME content and PES require model-reported explicit practitioner attribution plus verbatim diagnosis/support quotes found in the actual transcript; absent/invalid evidence clears those fields server-side. Evidence metadata is not shown as a technical panel. This is a conservative guard plus human review, not a guarantee of clinical correctness or automated verification of speaker identity.

## Transcript and review

The original transcription is displayed without translation or fabricated speaker labels. The service/response boundary can later carry reliable provider diarization, but this milestone does not invent it.

The existing studio's note-section/review styling is reused inline for structured note, SOAP and ADIME. All draft text is editable, blank sections are allowed, and each section has Reviewed and Needs clarification controls. Editing clears its reviewed state. Approval stays disabled until the currently selected format's sections are explicitly reviewed and unflagged, including blanks. Switching formats preserves local edits. Approve shows only: “This development preview has not saved a clinical record.” It makes no save request or clinical approval record.

Technical errors are logged with safe fixed reasons/allowlisted diagnostics. The practitioner sees localized generic messages, never provider error bodies, keys, cost, model IDs or HTTP diagnostics. Transcripts/drafts are rendered through textContent/value, never untrusted HTML.

Temporary server uploads are removed in finally on validation, success and processing failure. There are no database writes, public raw-audio storage, browser storage, IndexedDB, offline sync or background uploads. Provider retention/compliance is not established by these local safeguards. This remains a controlled fictional-data development POC, not an authenticated production clinical service or a certification claim.

## Automated checks

- `npm run build`: passed.
- Frontend suite: **40 passed**, including six new recorder/scribe tests covering consent gating, no permission request on construction, pause/resume/timing, mute on withdrawal, delayed permission races, denial/unavailable/unsupported states, interrupted tracks, Blob/container creation, single completed capture, disposal and manual retry wiring.
- New backend suite: **7 passed, 71 assertions** with HTTP fakes and stray-request prevention. Covers single shared STT request, documentation schema, no database calls, context inclusion/exclusion, null sections, unsupported PES/diagnosis removal, failed transcription, preserved transcript and documentation-only retry, temporary-file cleanup and safe errors.
- Consultation preview regression suite: **4 passed, 300 assertions** after replacing its simulated-recorder markup expectations.
- Full `php artisan test --compact`: **76 passed, 1 pre-existing unrelated failure, 2305 assertions**. The unchanged `AppointmentPreviewTest::test_patient_and_consultation_connections_and_dashboard_use_shared_records` rejects the practitioner name Camille Bernard in the dashboard header. No appointment implementation or test was changed.

No paid API requests were made by automated tests. Existing voice-note POC regressions are included in the full suite. The pre-existing Xdebug DLL warning remains an environment warning.

## Browser QA status and exact manual checklist

**No live microphone, real consultation AI request, or rendered responsive Chrome result is claimed for this task yet.** The browser automation host reported unavailable. Native Chrome was minimized; obtaining its state failed with “window is minimized; call activate_window, refresh with get_window, then retry get_window_state”. Launching Chrome and retrying the binding left it minimized. The available CUA surface did not expose a working activation/restore method. The user was asked to restore Chrome and offered a spoken fictional-test check while independent checks continued.

HTTP 200 checks and mocked pipeline tests are not a successful live browser scribe test. Only native recorder lifecycle unit tests have executed capture states so far; no physical microphone browser has been verified. No browser family is currently listed as fully tested for this new milestone.

When Chrome is restored, with the server running in a normal network-enabled context:

1. Open the EN workspace above; confirm Léa Martin and the compact fictional context. No microphone prompt should appear on load.
2. Optionally use the patient profile → New consultation path and confirm the same patient is preselected. Enter fictional reason/context and continue.
3. With acknowledgements unchecked, Record must be disabled. Check both acknowledgements and press Record. Allow the expected microphone prompt manually if needed.
4. Speak the request's fictional breakfast conversation: oats most mornings, skipped breakfast twice weekly, current weight 64 kg, practitioner discussion of daily breakfast plus a protein source and food-diary review next visit.
5. Pause: timer must stop and microphone tracks must mute. Resume: active timer continues. Withdraw consent: capture pauses; resume stays unavailable until reconfirmed.
6. Stop once with consent confirmed. Verify actual processing → transcript → editable draft. Do not expect invented speaker attribution.
7. Verify breakfast pattern, 64 kg, discussed breakfast/protein goal and food-diary follow-up; verify no unsupported diagnosis or PES.
8. Change a draft field; its Reviewed checkbox must reset. Review SOAP/ADIME and explicitly review blanks. Flagging blocks approval. Approve only shows the no-record-saved notice.
9. For a real failure, verify audio playback and manual Retry Analysis. A documentation failure should preserve the transcript and retry only documentation. There must be no automatic second request.
10. Discard and test Dictate After Consultation with a fictional short summary. Separately select Upload Voice Note and use an existing fictional WAV/MP3. Verify the same documentation flow and configurable format/size checks.
11. Repeat controls/error labels in FR; the transcript should remain in its original spoken language.
12. Inspect Chrome responsive widths **1440, 1024, 768 and 390**. Check recorder controls, consent, context, transcript wrapping, editable sections and no page horizontal overflow.
13. Reload: temporary audio, transcript, edits and review state disappear. Confirm no patient/clinical record was saved.
14. Open both existing voice-note POC URLs and verify their upload-to-patient-info workflow remains separate and functional.

## Files created

- `app/Services/AI/PrimaryTranscriptionService.php`
- `app/Services/AI/ConsultationDocumentationService.php`
- `app/Http/Controllers/ConsultationScribeController.php`
- `resources/js/consultation-scribe.js`
- `lang/fr/scribe.php`, `lang/en/scribe.php`
- `tests/Feature/ConsultationScribeTest.php`
- `tests/Frontend/consultation-scribe.test.mjs`
- This report.

## Files modified

- `app/Http/Controllers/Poc/PractitionerVoiceController.php` — delegates transcription to the shared configured service.
- `resources/views/components/consultations/workspace.blade.php` — upgrades the existing recorder and inline draft review.
- `resources/js/consultations.js` — mounts the live scribe, including the prepared patient workflow; removes simulated recorder.
- `resources/css/consultations.css` — scoped live capture, compact context and narrow-screen controls.
- `lang/fr/consultations.php`, `lang/en/consultations.php` — truthful recording/consent/privacy/approval wording.
- `config/voice-poc.php`, `.env.example` — bounded recording duration.
- `routes/web.php` — isolated analyze/document routes.
- `tests/Feature/ConsultationPreviewTest.php`, `tests/Frontend/consultations.test.mjs` — revised legacy simulation assertions.
- Generated Vite assets and manifest.

No patient-management, appointment, meal-plan, Super Admin or database implementation was added.
