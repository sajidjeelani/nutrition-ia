# Patient Engagement and Meal Check-ins — development preview

Completed 6 November 2026. This milestone extends the existing patient-plan preview without rebuilding scribe, documentation or plan generation.

## Routes and supplied data

- http://127.0.0.1:8000/fr/previews/patient/plan
- http://127.0.0.1:8000/en/previews/patient/plan
- Named route: preview.patient.plan.

The standalone route supplies a localized, explicitly fictional two-day patient-visible sample using the existing meal-plan shape. It does not load a real clinical record. The consultation workspace also provides a Patient engagement action after plan approval; this reuses the current generated plan and deliberate patient-visible notes through the existing presentation allowlist. No route persists check-ins.

## Patient experience

Today shows the first plan day, reviewed goals, applicable meal controls, daily check-in and existing next steps. The notice explicitly identifies Day 1 as the preview day; no calendar start date is invented.
Plan shows all supplied days; meal check-ins remain available for the first preview day.
Progress shows factual meal check-in counts, goals marked On track, original comments and daily responses. It infers no clinical outcome or adherence score.

Meal choices: Not yet, Completed, Partially completed, Skipped.
Goal choices: Not marked yet, On track, Working on it, Need help.
Daily choices: Great, Okay, Difficult, plus an unselected state.
Meal and daily notes are optional, bounded to 500 characters and rendered as plain text.
Navigation preserves state while the page remains loaded. Selecting a view moves to its content start and updates the accessible pressed state.

## Local photo preview

JPEG, PNG and WEBP are accepted up to 5 MB, with MIME, size and basic signature checks. Thumbnails use browser object URLs only. Replacement preserves the previous image if validation fails; successful replacement/removal revokes the old URL. Disposal and changed-plan installation release outstanding image URLs. An asynchronous validation result cannot restore a removed/disposed image.
No photo upload endpoint, AI interpretation, food identification or nutrition calculation was added.

## Practitioner view and reuse

The separate Patient Check-ins / Since last visit panel displays the same current in-memory meal, goal, note, photo and daily entries. It includes existing follow-up content and explicitly states that nothing has been saved or added to consultation context.
The shared engagement component and state adapter are used by both the standalone route and approved-plan workspace. Meal presentation reuses the patient plan renderer; goal/question/action cards use a lightweight shared card builder. This is not a CMS.
Practitioner evidence, review flags, SOAP/ADIME/PES fields, diagnostics, provider details and internal notes are not part of the patient projection. Practitioner notes only enter when explicitly marked patient-visible in the existing editor.
Book Follow-up displays a localized unavailable-in-preview notice; it creates no appointment.

## Localization and privacy boundaries

All application interface labels are supplied by FR/EN translation files. French remains the default through the existing locale middleware and root redirect. The standalone fictional plan has localized sample content. Generated source content is displayed as supplied; no transcript translation or arbitrary-language translation was added.
Switching locale navigates to its locale-aware route and resets current-page check-ins. A future preferred-language setting can supply the component labels without changing the state adapter.
State lives in the current JavaScript runtime. No localStorage, sessionStorage, IndexedDB, engagement database, save API, AI request or notification is used. Reload/navigation discards the entries. Existing Laravel locale/session architecture is unchanged.
No compliance certification or allergen-safety guarantee is claimed.

## Verification

- npm run build: passed; final navigation and spacing refinements are included in generated Vite assets.
- node --test tests/Frontend/*.test.mjs: 59 passed, 0 failed.
- Focused PHP checks (PatientEngagementPreviewTest, PatientPlanPreviewTest, NutritionPlanTest): 14 passed, 164 assertions.
- Full php artisan test --compact: 93 passed, 1 pre-existing unrelated failure, 2486 assertions. The failure remains AppointmentPreviewTest.php:63, whose dashboard-wide assertDontSee('Camille Bernard') conflicts with the practitioner header.
- Feature tests cover localized view data/JSON boundaries, unsupported locale rejection, no write route, French root redirect and approval-gated workspace markup. Automated provider interactions are mocked; no paid AI request is performed by automated tests.
- Frontend tests cover state updates, bounded notes, goal/daily selections, reset, MIME/size/signature validation, object URL lifecycle and validation/removal races. Existing patient-projection tests cover hidden internal data and text rendering.

### Real Chrome verification

Fictional data only. Across the milestone and final verification:

1. Opened Today; marked breakfast Completed and entered a meal comment.
2. Attached the synthetic local fictional-meal.png fixture; a thumbnail appeared. The Network panel showed only its local blob URL, with no save/upload/AI request.
3. Marked one goal On track and entered an Okay daily check-in and comment.
4. Switched Plan → Progress → Today; meal, note, photo, goal and daily state remained available.
5. Opened practitioner preview in the same runtime and observed those exact entries and factual counts.
6. Removed a newly attached local photo; the thumbnail/remove action disappeared and the meal note remained.
7. Reloaded; the temporary note/photo were gone and meal status was Not yet.
8. Switched EN → FR using the language switcher; French labels, sample content and locale URL rendered.
9. Inspected 390, 768, 1024 and 1440 CSS-pixel viewports. Text and controls wrapped within the visible page; no horizontal overflow was observed. Mobile navigation and form controls remained reachable.
10. Verified the final rebuilt Plan navigation opens at its content start; Progress renders a single set of factual counts and retains the entered comment.
11. Clicked French Book Follow-up; it displayed the unavailable-in-development-preview notice without claiming a booking.

Earlier browser URL-guard interruptions were resolved by opening the local patient route in Chrome. No guard was bypassed. Final checks completed on the loaded route.

## Files created

- resources/js/patient-engagement.js
- resources/css/patient-engagement.css
- resources/views/components/nutrition-plan/engagement.blade.php
- resources/views/pages/previews/patient-plan.blade.php
- lang/en/engagement.php
- lang/fr/engagement.php
- tests/Frontend/patient-engagement.test.mjs
- tests/Feature/PatientEngagementPreviewTest.php
- docs/patient-engagement-preview.md

A synthetic image fixture used only for QA is at storage/framework/testing/fictional-meal.png. Test outputs are stored alongside it as engagement-frontend.txt and engagement-php.txt.

## Files modified

- routes/web.php
- resources/js/app.js
- resources/js/nutrition-plan.js
- resources/views/components/consultations/nutrition-plan.blade.php
- resources/views/layouts/consultations.blade.php
- vite.config.js
- public/build/manifest.json and generated assets

## Limits and stopping point

This is a controlled development preview, not an authenticated patient portal or permanent clinical record. No real delivery, booking, production authentication, database persistence, photo AI, notifications, email/SMS/WhatsApp, CIQUAL, analytics or unrelated appointment/dashboard work was added.
Standalone data is a fictional sample. Changes to an approved workspace plan produce a fresh engagement snapshot; check-ins are not reconciled across edited plans. The final standalone workflow was exercised live in Chrome; the existing workspace entry remains covered by feature markup checks and shared-module tests rather than another paid plan generation.

Stop after Patient Engagement Preview.
