# Clinical Documents, Letters & Templates

Phase 1C.2F — development preview, 6 November 2026.

## Workspace and document flow

1. **Integration:** open `/{locale}/previews/nutritionist/consultations/lea-martin-1/workspace`, then Documents. The existing consultation, transcript, documentation and nutrition plan stay in the same mounted workspace. Tabs do not reload or discard in-memory edits. The new POST route is `preview.consultations.clinical-documents`, at `/{locale}/previews/nutritionist/consultations/{fixture}/clinical-documents`.
2. **Document types:** GP progress letter, referral response, nutrition care plan, consultation summary and progress note. Each has its own section definition and required-section list.
3. **Dedicated service:** `ClinicalDocumentService` assembles sources and validates output. It depends on the provider-independent `DocumentDraftGenerator` interface. `OpenAiDocumentDraftGenerator` adapts the existing configured client; it makes one request, disables provider storage and has no retry. The recorder, extraction, consultation documentation and nutrition-plan services were not repurposed for document generation.
4. **Templates:** `config/document-templates.php` defines IDs, types, translated names/descriptions, section keys, required sections, patient visibility and recipient type. Custom templates allow a local name, one of the five document types, up to eight headings and bounded style instructions. There is no permanent template designer or file parsing. Word/PDF import is clearly marked Coming later.
5. **Evidence:** reviewed consultation fields take priority, followed by an optionally included approved/reviewed plan and explicitly selected server-resolved history. Use reviewed consultation copies the edited current fields; the practitioner reviews that source snapshot before generating. A clearly labelled fictional source example is available without altering the recorder. Raw transcript alone cannot generate a document. The browser sends history keys, never arbitrary historical records. The server supplies only minimal selected patient identity. Output has bounded exact schema keys and section order. Unknown source references, unsupported numbers and model HTML are rejected or removed/flagged. A limited high-risk vocabulary check supplements these checks. Historical and current sources remain separate. These checks do not constitute complete semantic or clinical fact verification.
6. **Recipients:** name, role, practice, address and email are entered by the practitioner. Missing values stay blank. They are rendered separately from generated content, so the model cannot populate a fictional doctor. There is no lookup, email, send or integration action.
7. **Editing and review:** title, date, recipient, headings, section content, closing and an internal practitioner note are editable. Section edits reset section review; document-level edits reset reviews. Required sections must contain text and be reviewed. Optional blank sections are allowed. Needs changes blocks approval. Approval only marks the local preview and states that nothing was saved or sent. The directory keeps independent documents during the current page session.
8. **Regeneration:** an explicit confirmation precedes regeneration. Cancel makes no request. Existing text is replaced only after a valid successful response; failure leaves the previous document and edits intact. There is no automatic retry.
9. **Redraft/restore:** one selected section receives the current text, its cited evidence and a style request. Other sections stay unchanged. The previous version remains in memory for Restore previous version. Live QA exposed a redraft adding other selected historical measurements to a summary; the final implementation narrows the source catalog to the section's citations and current text, and rejects newly introduced numeric facts. Rejected redrafts preserve the original section. The regression test covers this case. Semantic equivalence still requires practitioner review.
10. **Print:** approved documents open an A4 browser print preview with fictional configurable practice letterhead, document date/title, supplied recipient, minimal patient identity, clinical sections and signature. Navigation, editor buttons, review controls and development notices are excluded from the printable document. Internal practitioner notes are never printed. Browser-owned header/footer metadata is controlled by the user's print settings. There is no server PDF or automatic export/send.
11. **Languages:** French and English labels, template names and headings use `clinical_documents.php`. Generation instructions request the current workspace language. Transcript text is not translated. Both locale routes and all five language/type combinations are covered by mocked tests. A real English document was generated; French UI was inspected without another paid generation.
12. **Patient copies:** care plans and consultation summaries support simpler language. Known practitioner-only consultation/plan fields and raw supporting speech are excluded from patient-copy provider input, and the internal-notes section is omitted. Practitioners may manually add a term and an editable plain-language explanation. No automated medical glossary or independent education generation was added. Freeform practitioner-entered source text must still be checked for patient suitability.

## Files

13. **Created:**
- `config/document-templates.php`
- `config/practice-preview.php`
- `app/Services/Documents/DocumentDraftGenerator.php`
- `app/Services/AI/OpenAiDocumentDraftGenerator.php`
- `app/Services/AI/ClinicalDocumentService.php`
- `app/Http/Controllers/ClinicalDocumentController.php`
- `resources/views/components/consultations/clinical-documents.blade.php`
- `resources/js/clinical-documents.js`
- `lang/en/clinical_documents.php`, `lang/fr/clinical_documents.php`
- `tests/Feature/ClinicalDocumentTest.php`
- `tests/Frontend/clinical-documents.test.mjs`
- this report.

14. **Modified:** `routes/web.php`, `app/Providers/AppServiceProvider.php`, `resources/views/components/consultations/workspace.blade.php`, `resources/js/consultation-scribe.js`, `resources/js/nutrition-plan.js`, `resources/css/consultations.css`, and generated `public/build` assets. No unrelated appointment/dashboard implementation was changed.

## Verification and limitations

15. **Build:** `npm run build` passed. No packages were added.
16. **PHP:** focused document tests: 13 passed, 99 assertions. Full suite: 112 passed, one existing unrelated AppointmentPreviewTest failure, 2713 assertions. Its line 63 rejects the practitioner's name Camille Bernard anywhere in the dashboard HTML, including its unchanged profile header. All automated provider interactions use HTTP fakes, with stray requests prevented. No paid automated requests.
17. **Frontend:** `node --test tests/Frontend/*.test.mjs`: 67 passed, zero failed. Coverage includes independent directory items, editing/review reset, required/optional sections, Needs changes, scoped replacement and restore, cancel with zero request, failed regeneration preservation, one-request transport, local reset and safe rendering. Logs: `storage/framework/testing/clinical-documents-frontend.txt`, `clinical-documents-focused.txt`, `clinical-documents-php.txt`.
18. **Chrome:** opened Documents in the real workspace; supplied/reviewed fictional source text and selected historical measurements; generated one real GP letter. It kept current 66 kg distinct from historical dated 64/65 kg, left the recipient blank and added no diagnosis. Edited purpose, marked Reviewed, edited again and verified reset. Tested a real section redraft and restored the previous text. Verified Needs changes disabled approval, resolved it, approved, observed the no-save/no-send notice and opened a one-page browser print preview. Inspected editor at 390/768/1024/1440, mobile letterhead, stacked template cards, section controls, French labels and stacked recipient fields; no horizontal overflow was visible in inspected regions. Locale navigation/reload reset the test document as intended. Final redraft restriction was verified with deterministic HTTP-fake regression tests; no additional paid redraft was needed.
19. **Limits:** this is a fictional, current-page preview, not a clinical record system. Reload/navigation clears documents and restore history. Source references and numeric/vocabulary checks cannot prove semantic correctness, temporal attribution or clinical validity; practitioner review is mandatory. Generating a document can leave required sections blank when evidence is absent. There is no permanent storage, authentication, sending, PMS integration, arbitrary Word/PDF import, booking, analytics or notification feature. The first live request on the sandboxed port 8000 server timed out because outbound networking was restricted. An unauthenticated connectivity check outside the sandbox succeeded; a separate network-enabled loopback server on port 8001 enabled the live test. It does not change the existing port 8000 server. The environment's pre-existing Xdebug DLL warning remains.

## Preview

Verified live server: `http://127.0.0.1:8001/en/previews/nutritionist/consultations/lea-martin-1/workspace` and the corresponding `/fr/` URL. Choose Documents.

For a normal local session: run `php artisan serve --host=127.0.0.1 --port=8000` from a terminal with outbound provider access, then use the same paths on port 8000. Use `npm run dev` while editing assets, or `npm run build` for compiled assets.

Stop after Phase 1C.2F. No later milestone has been started.
