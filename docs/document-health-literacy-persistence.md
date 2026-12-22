# Phase 1D.3 — persisted documents and patient explanations

Implementation: 9 November 2026. This milestone uses the existing local/testing fictional practitioner resolver. It adds no authentication, sending, notifications, audio storage, server PDF or template-import system.

## Storage and ownership

- Migration `2026_11_09_000003_create_documents_and_health_literacy` creates `clinical_documents`, `clinical_document_sections`, and `health_literacy_annotations` using InnoDB. It does not alter, reset or seed the Phase 1D.1/1D.2 tables.
- `ClinicalDocument` belongs to a practice, patient, consultation and server-resolved practitioner. Documents are scoped to their practice and creating practitioner. Composite foreign keys enforce consultation/patient/practice and practitioner/practice ownership.
- `ClinicalDocumentSection` has a stable UUID and unique document/section key. A draft save updates existing sections, preserving their IDs. Recipient fields, patient-copy/include-patient flags, content, review flags, closing and internal note are saved in one transaction. A version counter rejects stale saves.
- Built-in documents store a template reference. Custom documents freeze only their bounded name, headings and style instructions, without creating a reusable template library.
- Generation, whole-document regeneration and section redraft reuse `ClinicalDocumentService` and `DocumentDraftGenerator`. They do not persist. Only explicit Save draft writes application data. No provider response envelopes, IDs, usage, costs, prompts or credentials are stored.
- Approval checks required sections, headings, reviewed nonblank content and Needs changes flags, then locks the saved version. Approved documents are read-only; formal revision/amendment and audit history are deferred. Browser print uses the reopened approved document and excludes the internal note and practitioner-notes section.

## Health literacy

- `HealthLiteracyAnnotation` references a real plan or clinical document and, for documents, its stable section record. Source type is restricted server-side to patient-facing nutrition plans and patient-copy consultation summaries/care plans. Composite foreign keys enforce practice/patient/source ownership.
- Patient source sections mirror the existing allowlisted JavaScript projection. Transcript, SOAP, ADIME, PES, raw history and internal notes are excluded. Shared plan notes require the existing explicit visibility flag.
- Existing UTF-8 FNV signatures and Unicode code-point ranges are retained. A SHA-256 digest additionally guards exact source identity. Occurrence indices are zero-based. Save validates the exact term, occurrence, range and source signature; overlapping accepted annotations in the same section/language are rejected.
- Save explanations updates stable UUIDs transactionally and uses a set-version hash to reject concurrent stale saves. Manual/AI origin, locale and all four review states are persisted. Generation remains unsaved and performs no automatic retry.
- Source edits leave prior annotation rows in place. Signature/digest/range mismatches classify them as stale at runtime. Patient projections include only accepted, current, source-matching and locale-matching definitions. Editing and reaccepting an explanation is explicit. Omission does not delete rows; Remove followed by Save is an explicit hard removal. No annotation audit or removal history exists yet.
- Patients receive term, explanation and necessary section/range interaction data, without review status, origin, practitioner identifiers, source record IDs or signatures. Accessible tap/click panels and print glossary reuse the existing renderer.

## Routes and integration

- `/{locale}/nutritionist/consultations/{consultation}/documents`: stored directory/editor.
- `/{locale}/nutritionist/documents/{document}`: reopen a draft or approved document.
- `/{locale}/nutritionist/materials/{sourceType}/{source}/explanations`: saved-source explanation editor.
- `/{locale}/development/patients/{patient}/documents/{document}`: approved patient-copy document.
- The existing development patient plan route loads persisted accepted explanations.
- Documents links are available in the stored workspace, saved consultation and compact patient-profile directory. Existing fixture routes remain separate previews.
- `ClinicalDocumentPolicy` and `HealthLiteracyAnnotationPolicy` protect view/create/update/approve/remove capabilities. Patient routes use `ClinicalContext`, resolve ownership server-side and fail closed outside local/testing.
- Interface locale remains separate from stored content locale. Switching FR/EN never translates saved wording. Document metadata language is fixed after its first save; a new document can choose either language.

## Verification

- Real WAMP MySQL `nutrition_saas`: connection passed. Existing migration status checked before changes. Only additive `php artisan migrate` was used.
- Baseline fingerprints for all 14 existing clinical/plan/engagement tables are in the local testing directory; verification compares original rows without exposing their text.
- Focused PHP checks: 13 passed, 144 assertions. All automated tests force SQLite `:memory:`; provider calls are replaced with deterministic fakes and stray HTTP requests are prevented. Rollback and cross-owner negative cases run only there.
- Frontend checks: 89 passed. Coverage includes restore, stable identities, review/approval state, manual annotation, stale/locale suppression, explicit removal, pending transport, validation/network failure, no retry and no browser storage.
- Assets compile with Vite. Full regression and real browser QA are recorded in the final update to this report after completion.

## Files

Created: migration above; three models and two policies; `DocumentTemplates`, `ClinicalDocumentStore`, `PatientMaterialSources`, `HealthLiteracyStore`; `StoredDocumentRequest`; `StoredDocumentController`, `StoredLiteracyController`; four views under `clinical/documents` and `clinical/literacy`; `stored-materials.js`; matching `stored_documents.php` language files; `DocumentPersistenceTest.php`, `stored-materials.test.mjs`; this report.

Modified: scoped clinical resolver and Patient/Consultation relationships; policy registration; text-whitespace middleware configuration; web routes; shared document and health-literacy components/state modules; app entry point; stored-plan annotation rendering; consultation CSS; stored workspace/consultation/profile/plan views; generated Vite assets; README.

## Limitations

This remains fictional local development software without production authentication. Approved documents have no revision path. Undo/redraft restore history remains in memory. Photos, imported templates, notifications, sending, files/PDFs and clinical audio are not persisted. Source/reference and plain-language checks cannot independently establish clinical correctness; practitioner review remains necessary. The environment's pre-existing Xdebug DLL warning is unchanged.

## Final close-out — 9 November 2026

Phase 1D.3 — Persisted Documents & Health Literacy complete.

All 166 PHP tests passed (3,183 assertions), all 89 frontend tests passed, and Vite built successfully. Fixed an adjacent Blade directive parsing error in the shared workspace tabs. Real Chrome saved, reopened, edited and approved a fictional GP letter; reloading retained its title and review state, and approved fields and Save were disabled. A manual English definition of “protein” was accepted and explicitly saved against the existing approved plan. Reload restored it; the patient plan displayed its interactive definition and glossary. Desktop and 390px interaction were verified; the French approved document also rendered at 390px with wrapped controls and read-only messaging. MySQL confirmed one approved document, seven related sections, one accepted current annotation, zero invalid relationships, and unchanged baseline fingerprints for all original records. No paid AI request was made.
