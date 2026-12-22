# Pre-Visit Intelligence / Next Consultation Preparation

Phase 1C.2E, completed 6 November 2026. Development preview with controlled fictional history only.

## Workflow and sources

1. Preparation routes: `/fr/previews/nutritionist/consultations/create?patient=lea-martin` and `/en/previews/nutritionist/consultations/create?patient=lea-martin`. Existing named route `preview.consultations.create` is retained.
2. Léa Martin's patient overview has a Next Consultation card and Prepare Next Consultation action. Existing New Consultation entry uses the same preparation flow.
3. The brief includes Since Last Visit, Previous Plan, Open Goals, Recent Measurements, Patient Check-ins, exact Patient Comments, Follow-up Items and Things to Review Today.
4. `config/previsit-preview.php` supplies a clearly identified fictional historical snapshot. `PreVisitBriefService` normalizes it into source-bound entries with value, source type, source ID and date. Existing plan and engagement shapes are reused; there is no persisted patient engagement claim.
5. Two historical goals retain the latest patient-entered statuses. No achievement or clinical judgment is inferred.
6. Measurements show dated historical weights of 64 kg and 65 kg. No BMI, score or interpretation is calculated.
7. Meal counts are factual: three recorded, two completed, one partially completed, none skipped. Daily check-in and exact comments remain separately identifiable.
8. Review topics come only from explicit open goals and practitioner follow-up records, including reviewing the food diary. There is no generated discussion-topic request.
9. Seven historical sections can be selected independently. Start Consultation mounts the existing recorder. The workspace displays chosen history separately. Only allowlisted section keys travel in the request; the server reconstructs their source records. Deselected sections do not reach the provider. Arbitrary browser-supplied historical text is prohibited.
10. Provider input separates historical context from the current transcript and practitioner preparation. With history selected, current note fields require verified exact excerpts from today's transcript; unsupported fields become blank. Tests retain historical 64 kg separately while current evidence reports 66 kg. Historical goals/comments cannot become today's claims merely because they appear in history.
11. History never enters the displayed transcript. The transcription result remains its only source.
12. French and English labels and fixture text use matching translation files. French remains the existing default; switching language retains the preparation route and patient query.

## Verification

13. Native Chrome inspected the preparation page at widths 390, 768, 1024 and 1440. Source cards, labels and forms wrap within the viewport; no horizontal overflow was visible in inspected regions. Mobile history labels are separate touch targets. A final mobile action adjustment stacks Start Consultation above Cancel; reloading the rebuilt assets in Chrome confirmed the full-width Start button at 390px.
14. Created: `config/previsit-preview.php`; `app/Services/Consultations/PreVisitBriefService.php`; `resources/views/components/consultations/previsit-brief.blade.php`; `resources/js/previsit.js`; `lang/en/previsit.php`; `lang/fr/previsit.php`; `tests/Feature/PreVisitBriefTest.php`; `tests/Frontend/previsit.test.mjs`; this report.
15. Modified: `app/Http/Controllers/ConsultationPreviewController.php`; `app/Http/Controllers/ConsultationScribeController.php`; `app/Services/AI/ConsultationDocumentationService.php`; `resources/views/pages/consultations/create.blade.php`; `resources/views/layouts/consultations.blade.php`; `resources/views/pages/patients/tabs/overview.blade.php`; `resources/views/components/consultations/workspace.blade.php`; `resources/js/consultations.js`; `resources/js/consultation-scribe.js`; `resources/css/consultations.css`; generated `public/build` assets.
16. `npm run build` passed. No packages were added.
17. `php artisan test --compact`: 100 passed, 1 known unrelated failure, 2617 assertions. The existing `AppointmentPreviewTest` line 63 rejects Camille Bernard anywhere in the dashboard HTML, conflicting with the practitioner's header name. Pre-visit tests pass. Provider calls use HTTP fakes, with no paid requests. PHP syntax checks passed.
18. `node --test tests/Frontend/*.test.mjs`: 61 passed, zero failed. Output logs are under `storage/framework/testing/previsit-frontend.txt` and `previsit-php.txt`.
19. Real Chrome verified patient profile → preparation → existing workspace; historical cards and exact comments; deselecting measurements excluded 64/65 kg from the selected workspace panel; selected comments remained; recorder stayed ready and transcript empty. Back returned to preparation without duplicate workspace state. French labels and preserved language-switch route were checked. FR/EN preparation and profile HTTP routes returned 200. No microphone recording or paid provider request was needed for this deterministic boundary verification.
20. Limitations: history is a fictional fixture for Léa only. Reload/back resets in-memory selection and consultation state. With history selected, current fields use exact verified excerpts rather than polished paraphrases and may retain the transcript language. Quote provenance does not prove correct semantic classification or clinical validity; practitioner review remains necessary. No new persistence, authentication, notifications, booking, photo AI, analytics or production integrations were implemented. Optional AI brief was omitted. The environment still emits its pre-existing Xdebug DLL loading warning.
