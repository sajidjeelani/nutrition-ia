# Phase 1E.6 implementation and verification report

21 November 2026. **Phase 1E.6 — Patient Rights, Account Closure & Support Operations COMPLETE.** The local milestone includes verified functional and security workflows, the bilingual staff visual matrix, and authenticated Chrome console, network, and response-header checks. The patient matrix has the documented post-closure limitation below. Production readiness and legal approvals remain separate. Phase 1E.7 has not started.

| Required report item | Implementation / evidence |
|---|---|
| 1. Baseline | Before changes: 307 PHP tests / 4,889 assertions, 102 frontend tests, ten applied migrations. Build/diff pass. Existing Phase 1E.5/1E.4 uncommitted work preserved. |
| 2. CNIL sources | Eight official pages reviewed, source URLs and access date 20 November 2026 in [privacy operations](../privacy-operations.md). Applicability/deadlines/roles remain SUBJECT TO LEGAL/DPO REVIEW. |
| 3. Model | DataRightsRequest + append-only DataRightsEvent + PrivacyExport; public UUIDs, composite patient/practice FKs, user references, timestamps, version and bounded review evidence. Notes/explanations encrypted. |
| 4. Types | access, export, rectification, restriction, erasure_review, account_closure, objection_review, other_privacy. No internal delete operation. |
| 5. State machine | Central transition map and optimistic version/row locking. Terminal completed/rejected/cancelled cannot reopen; early patient cancellation retains history. |
| 6. Patient self-service | Authenticated active portal intake/history/detail/cancel, FR/EN; 500-character explanation, unnecessary-health-data warning, explicit review/closure notice. |
| 7. Staff queue | FR/EN owner/admin queue, type/status filters, patient/date/assignment/verification; no clinical snippets. |
| 8. Scoping | Current practice/patient resolvers and service-level roles/scope enforced for reads/actions/export. Ordinary practitioners denied. Cross-practice/copied-ID and cross-patient tests. |
| 9. Identity | Session is one signal; staff explicitly records verified actor/time. Review/rejection possible without verification; approvals/execution require it. No document uploads or automated legal identity determination. |
| 10. Decisions | Approved/partially approved/rejected with allowlisted reason and encrypted optional internal note. Assignment only active same-practice owner/admin users. |
| 11. Rectification | No clinical mutation in the case controller/service. Completion stores a bounded normal-workflow reference; provenance stays in ordinary clinical/account workflow. |
| 12. Erasure | Review only; no clinical deletion implemented. Approved erasure cannot be completed as though deletion occurred. |
| 13. Restriction | Review/reference only; no automatic clinical hiding/freezing or claim of restriction enforcement. |
| 14. Closure | Reviewed/verified request, owner/admin, fresh password/MFA proof where applicable, explicit checkbox/reference, transaction and required audit; distinct portal_status=closed. |
| 15. Closed authentication | Generic login denial; already-established patient portal session signs out on next protected request; no portal/check-in access. User/Patient/care history remain. |
| 16. Reset/invitation | Existing eligibility blocks closed reset; closure revokes reset/remember/trusted/pending-invitation state; old activation and generic reactivation cannot reopen. No reopening endpoint. |
| 17. Registry | ExportRegistry central allowlist and separate LEGAL/PROFESSIONAL REVIEW REQUIRED categories. |
| 18. Contents | Explicitly selected profile/demographics, own check-ins, patient goals, approved plan/document projections, minimized consent/request history. Versioned JSON. |
| 19. Exclusions | Password hashes/MFA/recovery/trusted/reset/invitation credentials, APP_KEY/provider secrets/logs/raw audit HMACs excluded. Sentinel tests include intended public content and exclude internal/draft/transcript/security data. |
| 20. Disclosure gaps | Full professional record/internal notes/raw documentation/transcripts/unapproved/third-party data require separate legal/professional scope/redaction review. This package is not automatic complete access fulfilment or portability certification. |
| 21. Generation | Authorized reviewed requests only; selected categories persisted; same live scope safely reuses one artifact. Oversized scope fails without truncation. |
| 22. Storage/stream | Laravel encryption + dedicated non-public local privacy disk, UUID filenames; authenticated streamed JSON after required audit. No public URL/email attachment/custom archive crypto. |
| 23. Expiry | Configurable 1–24-hour artifact lifetime, signed viewer-bound links ten minutes, state/expiry/revocation rechecked on download. |
| 24. Cleanup | privacy:prune-exports --dry-run; private-path guard, count-only output, expired/revoked/orphan handling, truthful failure status, no evidence deletion/schedule. Local dry-run: zero eligible artifacts. |
| 25. Fresh authentication | Five-minute password confirmation bound to current security stamp; enrolled staff need existing MFA proof. No password/code in session. Export/closure retries return through the normal request page. |
| 26. Audit | Required submission/view/assignment/verification/decision/export generation/download/closure/completion plus bounded stage/cancel/support events. No free text/export content in audit metadata; rollback/no-byte tests on audit failure. |
| 27. Request retention | Null / LEGAL REVIEW REQUIRED in existing config/retention.php; no case/evidence cleanup or statutory period invented. |
| 28. Contact | Blank configurable name/email; practice-contact placeholder. Missing contact becomes a safety gap when PRIVACY_CONTACT_REQUIRED=true. No invented DPO. |
| 29. Support | Scoped owner/admin status-only view: account/portal state, verified/MFA yes/no, invitation/last login/case count. No clinical preview or secrets. |
| 30. Impersonation | Explicitly absent; no login-as or support access bypass added. |
| 31. Backups | Deleting an active artifact does not promise backup erasure; encrypted backup lifecycle/holds/restore suppression remain independent approvals. Shared private export storage also needs operational review for multi-node deployment. |
| 32. WAMP preservation | At migration, read-only comparison verified that all 209 existing rows across 26 non-migration tables and the ten original migration rows were unchanged. Subsequent fictional browser QA created cases, events, audit entries, and export metadata through the normal UI. The pre/post closure comparison preserved patient and user counts and clinical table checksums. |
| 33. Migration | Additive 000011 applied successfully; eleven migrations total. New request/event/export tables have 5/2/2 FKs respectively, InnoDB; no schema enum conversion. |
| 34. Isolation | PHPUnit SQLite :memory: forced, empty DB_URL; failures/expiry/cross-scope/race/rollback and synthetic artifacts remain isolated. Competing snapshot tests are not real concurrent MySQL/HA certification. |
| 35. PHP results | **331 passed / 5,102 assertions**, final code including locking/session corrections; 340.43 seconds. Twenty-four privacy-specific tests cover the new workflow. |
| 36. Frontend | 102 passed, zero failures. |
| 37. Browser QA | PASS: real Chrome patient intake, language switch, history and cancellation, staff review, export and download, account closure, old-session logout, generic fresh-login denial, and status-only support. |
| 38. Responsive QA | Staff queue, detail, and support PASS in Chrome at 1440, 768, and 390 CSS pixels in both languages. Patient post-closure matrix documented as a visual-evidence limitation. |
| 39. Legal/product decisions | Rights applicability, controller/processor roles, health-record disclosure/third-party scope, deadlines/responses, representatives/minors, contact, evidence/holds retention, clinical erasure/restriction execution, controlled reopening and large export procedure. |
| 40. Production blockers | Hosting/HDS, contracts, TLS, keys, mail, AI provider, backup and monitoring gates remain. Shared private export storage, cleanup ownership/schedule/alerts, and legal/privacy policies still need review. No production resources, deployment, provider approval, or compliance certification. |

## Routes and commands

- Patient: `/fr/patient/privacy`, `/en/patient/privacy`; account navigation includes Privacy & Data.
- Staff owner/admin: `/fr/practice/privacy`, `/en/practice/privacy`; support under `/practice/privacy/support` with locale prefix.
- Run normally: `php artisan serve`, `npm run dev` (or `npm run build`).
- Inspect cleanup first: `php artisan privacy:prune-exports --dry-run`. No cleanup schedule was added.
- Follow the [focused browser checklist](../privacy-operations.md#focused-browser-closure-checklist) with fictional data once the Computer Use bridge connects. Closure/fresh-auth sensitive actions may need the user's handoff under the installed Windows Computer Use policy; never send passwords or codes in chat.

## Files changed in this milestone

New: three privacy models; RightsWorkflow/ExportRegistry/ExportBuilder/PrivateExports services; PrivacyController; PrivacyHeaders middleware; PrunePrivacyExports command; migration 000011; config/privacy.php; routes/privacy.php; lang/fr/privacy.php and lang/en/privacy.php; four privacy Blade views; PrivacyOperationsTest; privacy-operations.md and this report.

Modified: PatientPortal middleware, PortalAccessStore closed-state guards, provider limiter definitions, audit/filesystem/retention configs, ProductionSafety/SecurityCheck, bootstrap secret/text flashing exclusions, patient-portal routes, patient/staff navigation and responsive portal CSS, .env.example/.gitignore, retention/data-map/DPIA documentation. Real `.env` untouched. Existing Phase 1E.5 and earlier uncommitted changes preserved.

## Verification notes

Build, Blade cache, optimize (config/events/routes/views), local release preflight, security-check in local mode, migration status, frontend tests and diff check pass. Development config/route/event caches were cleared after optimization before PHPUnit. Expected production gaps remain warnings in local diagnostics. Existing Xdebug DLL-path stderr warning and CRLF/LF Git notices persist; they are not new application/test failures.

FR/EN translation parity: **125 keys match**. All four compiled privacy views pass PHP syntax checks. These checks validate rendering/code, not responsive visual appearance. Full regression after the final lock-order refinement: 331 tests / 5,102 assertions. Synthetic export files under the isolated testing disk were checked/removed after tests; no active WAMP privacy export was downloaded.

No stored patient rights case or actual patient export was created on WAMP solely to work around the missing browser connection. No real patient data was used. The full UI/role/closure/export workflow is covered by isolated HTTP/service tests, but those results do not substitute for the requested real browser checks.

## Final-browser-only closure retry — 20 November 2026

The focused closure specification was reviewed without changing application code, CSS, templates, configuration or data. Computer Use could not list application windows: `Computer Use native pipe is unavailable: failed to connect native pipe: The system cannot find the file specified. (os error 2)`. The prescribed delayed retry and JavaScript reset/reinitialization produced the same result. The browser-specific connection also failed with the same error before selecting a tab.

No login, request submission, staff verification/assignment/decision, export generation/download, account closure, responsive inspection or console/header inspection was performed in this retry. All focused browser criteria remain PENDING; no browser success or milestone completion is claimed. The existing verified baseline remains 331 PHP tests / 5,102 assertions and 102 frontend tests; it was not rerun because no implementation changed. No credentials were guessed, authentication bypassed, privacy rows inserted, account states edited or WAMP data reset. Phase 1E.7 was not started.

Following the desktop setup check and requested restart, another fresh JavaScript session still could not list Windows applications. Direct built-in-browser creation also returned the same missing native-pipe error before opening a tab. No additional app permissions could be requested through the unavailable bridge. This remains an automation-connection blocker, not observed evidence of a Sève browser defect; the browser closure criteria remain pending.

## Patient browser verification — 21 November 2026

Computer Use reconnected. After Laravel was restarted on loopback, `/up` returned HTTP 200 and the fictional patient signed in through Chrome. The Privacy & Data navigation opened the English page. The language switcher opened the French version with the request selector, optional explanation, request history, and warnings about unnecessary health information and the distinction between portal closure and health-record deletion.

The patient submitted one access request, submitted and cancelled a rectification request, and submitted an account closure request for review. Chrome showed timestamps and retained the original submission in the cancelled request’s history. Read-only WAMP MySQL queries confirmed exactly three requests, each in its patient’s practice, with the expected workflow and audit events. The patient portal remained active and the export table was empty at this checkpoint.

Staff sign-in, review, export and download, final closure, support, the responsive matrix, and final reconciliation are pending. The previous automated verification baseline still applies.

### Staff review checkpoint

The fictional Owner opened the queue in English and French in Chrome. It showed the access and closure requests as submitted and the rectification request as cancelled. The French access detail also displayed the review-only wording for restriction, objection, and erasure. Through the normal staff UI, the Owner assigned the fictional access request, recorded identity verification, and approved the reviewed scope. The history showed all three actions. Staff export generation with the profile and approved-plan categories selected redirected to the current-password confirmation screen. Generation and download remain pending until the Owner confirms the password and the export action is retried.

After the Owner confirmed the current password, Chrome generated and downloaded one fictional export. The downloaded JSON contained only the selected `profile` and `approved_plans` categories. A spot check found none of the checked credential, internal-note, or transcript fields. The encrypted artifact existed in private storage, and WAMP recorded one generation and one download audit event. No contents or signed links are included in this report.

The Owner recorded identity verification and approved the fictional portal closure in Chrome. The final confirmation was prepared with a QA reference and left for the user. A read-only inventory recorded row counts and checksums for 30 tables before that action. The form shows the health-record and audit preservation warning, but also displays the generic correction workflow hint on the closure action. Final closure, session invalidation, and cleanup require follow-up verification.

After the user authorized submission, the first closure attempt required a fresh staff password. MySQL still showed an approved request, an active portal, and no closure audit. The user confirmed the password privately, and the second submission completed the request. Reloading the old authenticated private Chrome window redirected to patient sign-in. A fresh sign-in attempt in that window produced Sève’s generic invalid-credentials message. The staff Account Support page showed the portal as closed.

MySQL confirmed one closure audit and one revoked export. Comparing counts and checksums for all 30 tables before and after closure showed changes confined to the patient and user account tables, rights request and event tables, export metadata, and audit events. Patient and user counts were unchanged, the original requesting user still exists, and clinical table checksums matched. The export prune dry run identified one revoked artifact and no orphans. The normal prune command removed one artifact with zero failures and retained request, export, and audit records. The temporary local QA download was removed separately.

### Final visual closure — 21 November 2026

- **Functional security QA: PASS.** The previously verified review, export, closure, session invalidation, and cleanup workflows were not repeated.
- **Patient functional real-browser QA: PASS.** Before closure, authenticated Chrome showed the Privacy & Data page, EN → FR switching, the request selector and optional explanation, history and warnings. Access, rectification/cancellation, and closure-request submissions worked. Server-rendered responsive tests also exist. No functional patient UI defect was observed during those flows.
- **Patient post-closure responsive matrix: DOCUMENTED LIMITATION — NOT RE-RUN AFTER ACCOUNT CLOSURE.** The only patient used for real Phase 1E.6 QA was intentionally closed. Staff support showed the other portal records disabled, and a read-only WAMP query found zero active fictional `example.test` portal accounts. No replacement was created and the closed account was not reopened. Authenticated patient console, network, and header checks were therefore unavailable in this final pass.

| Authenticated staff page | EN 1440 | EN 768 | EN 390 | FR 1440 | FR 768 | FR 390 |
| --- | --- | --- | --- | --- | --- | --- |
| Privacy queue | PASS | PASS | PASS | PASS | PASS | PASS |
| Access request detail | PASS | PASS | PASS | PASS | PASS | PASS |
| Account support | PASS | PASS | PASS | PASS | PASS | PASS |

**Staff responsive QA: PASS.** Chrome DevTools set the exact widths above. The queue cards showed type, status, date, patient, assignment and verification. The detail showed history, identity and assignment, approval, and the export panel without a live download link after pruning. The completed closure detail was also inspected. Support showed the closed portal alongside the preserved account, with invitation state, last login, request count, email verification and MFA status. No credential material, clinical snippets, or impersonation controls appeared. The sidebar, mobile drawer, controls, badges, and longer French text stayed within the visible page width at the tested widths. The filtered queue preserved its closure type and completed status through EN → FR → EN, and the support locale switch stayed on support with the same closed status and active staff session.

**Console and network: PASS.** Chrome DevTools showed no unexpected application JavaScript errors on the representative queue, detail, and support views. Captured traffic contained the local document, compiled CSS/JS, favicon, and inline image where applicable. No AI, email, or external provider request was observed.

**Authenticated response headers: PASS.** Chrome captured HTTP 200 for the English queue and detail and French support. Each returned `Cache-Control: no-store, private`, CSP with `frame-ancestors 'none'`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, and `Referrer-Policy: no-referrer`. The local CSP allows loopback Vite sources for development.

The final pass used navigation and inspection only. It did not submit a request, change an account, or generate another export. No implementation, CSS, templates, or configuration changed. The baseline remains **331 PHP tests / 5,102 assertions**, **102 frontend tests**, and **11 migrations**. The full suite was not rerun for this report-only update. The legal and product decisions and production blockers in items 39 and 40 stay open independently of this milestone.
