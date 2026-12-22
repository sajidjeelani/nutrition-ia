# Phase 1E.4 — Review and verification

13 November 2026. Review of the existing staff-invitation and proxy/edge implementation after Claude's Phase 1E.3 closure. Status: **verification in progress; browser onboarding closure pending**. No deployment or provider approval.

## Current closure status — 20 November 2026

This summary supersedes the earlier chronological pending notes below. **Phase 1E.4 remains open.**

The final-responsive-only specification was read from the user's latest attachment. No application code, CSS, template, configuration, authentication or database behavior was changed for this request. Chrome inventory and one retry both failed with native-pipe error 2 before any window could be selected. No new responsive evidence was collected and no alternate automation bypass was attempted. The user has reported the remembered patient password does not work; there is no verified authorized patient session/current credential available for this closure. Per the specification, that exact blocker is retained and work stops without guessing, resetting or creating a replacement patient.

### Real Chrome header evidence matrix

These entries carry forward the actual 16 November inspections; they are not new runs or inferred from headless/harness coverage.

| Shared header / locale | 390 px | 768 px | 1440 px |
|---|---|---|---|
| Public login FR | Inspected, fit | Inspected, fit | Inspected, fit |
| Public login EN | Inspected, fit | Inspected, fit | Inspected, fit |
| Staff clinical directory FR | Inspected, fit | Inspected, fit | Inspected, fit |
| Staff clinical directory EN | Inspected, fit | Inspected, fit | Inspected, fit |
| Enrolled security page FR | Inspected, fit | Inspected, fit | Inspected, fit |
| Enrolled security page EN | Inspected, fit | Inspected, fit | Inspected, fit |
| Authenticated patient FR | **Not inspected** | **Not inspected** | **Not inspected** |
| Authenticated patient EN | **Not inspected** | **Not inspected** | **Not inspected** |

The authenticated patient home/Today, plan, progress/check-ins and account header/navigation cases remain open. Patient login rendering and the harness-rendered portal do not satisfy those cells.

### Remaining Team evidence under the final-responsive-only scope

- French **owner** Team basic rendering: 390 / 768 / 1440 still requires the owner's actual authorized session. Earlier French admin header/member observations do not establish owner coverage.
- French invitation fields/help/development-only notice and real invitation rows/cards: finish all three widths, including long fictional email, role/status/expiry and action layout. Do not submit/reissue/revoke invitations merely to repeat already-passed lifecycle tests.
- Revoke controls: visible desktop lifecycle action was exercised functionally; tablet/mobile visibility, non-overlap and containment remain unevidenced. No final revoke action is needed for visual QA.
- English Team members, long emails, status/expiry, reissue controls and form fields were inspected in real Chrome at all three widths. Retain these observations; only a light affected-case check is needed if a new shared fix is introduced. Do not infer missing revoke-control cells from this evidence.
- The known 390-pixel clinical search-icon/placeholder overlap remains outside scope unless it blocks interaction or causes page-wide overflow. It was not changed.

No implementation change means the latest unchanged baseline remains **292 PHP tests / 4,649 assertions, 102 frontend tests, Vite PASS, Blade cache PASS, diff check PASS**. The full suite was not rerun merely to reproduce it. Documentation whitespace was checked separately. No Phase 1E.5 work started.

- Real Chrome/WAMP PASS: owner and admin Team access in English; owner-invitation replacement denial (403, original preserved); practitioner invitation creation; activation with exactly one correct account/membership/profile and verified email; required-MFA clinical blocking followed by successful access after user-controlled enrollment; accepted-link single use; lifecycle reissue and revoke; truthful development-only delivery without external email.
- Existing-email browser rejection also passed on 16 November after explicit approval: the normal admin form using the existing admin address returned the safe existing-account validation error. Creation/revoke/accept audit counts stayed 4/2/1 and baseline account/membership rows stayed unchanged. No invitation or automatic account linking resulted.
- Responsive real Chrome evidence: public login, clinical directory and enrolled security headers FR/EN at 1440/768/390 fit. English Team member cards, long invitation emails, pending/revoked status/expiry, reissue controls and invite-form fields were inspected at those widths without visible page-wide overflow. French Team mobile header/members fit. The last attempt stopped before the remaining French invitation/form matrix; mobile/tablet revoke controls and owner French basic rendering have not been fully evidenced. Do not replace this with a blanket Team matrix PASS.
- Patient portal remains unverified while authenticated. The user reported their remembered patient password does not work. One observed patient form contained Camille's staff address, which is not a patient identity. No patient password was guessed or reset to obtain QA access. Current read-only verification confirms the existing patient account/portal is active and still linked to the same rows, but its last successful login/audit remains 13 November.
- Read-only WAMP recheck today: all original browser-baseline identities/memberships/clinical rows preserved; accepted practitioner has one User, one correct active membership, one correct profile, verified email, MFA and recovery acknowledgement; lifecycle invitations remain revoked; audits remain 4 creations / 2 revocations / 1 acceptance. The unaccepted Owner invitation retains database status pending but is now past its 19 November expiry; its effective display status should be expired. No new invitation was issued to replace an expired QA fixture.
- Windows Computer Use could not reconnect today: `failed to connect native pipe: The system cannot find the file specified. (os error 2)` on inventory and one retry. No browser action ran this turn. No alternate UI automation was used to bypass this failure.
- Latest recorded regression remains 292 PHP tests / 4,649 assertions and 102 frontend tests, build/Blade/diff checks passing. These are prior recorded results, not new runs today; no implementation change was made during this resume. PHPUnit isolation remains SQLite `:memory:` with empty DB_URL. The temporary port-8001 QA runtime was stopped previously; normal port-8000 configuration and `.env` were not altered.

Remaining closure work: finish the French Team invitation/form matrix and missing revoke-control responsive cases, verify authenticated patient headers FR/EN at the required widths using legitimate access, and reconcile final checks/results before marking the phase complete. Keep the historical pre-migration fingerprint and old-password evidence gaps documented. Do not start another milestone.

## Reviewed handoff

- Git contains the Phase 1E.3 closure and trusted-browser implementation. The closure report records the manual flows and distinguishes its SQLite-rendered responsive captures from real WAMP browser activity.
- Read-only WAMP checks independently confirm the QA practitioner's MFA confirmation, recovery acknowledgement, email verification, one recovery-use audit, one regeneration audit, one completed staff-reset audit, and seven recovery codes remaining. No factor values were exported.
- Migrations 000001–000009 are already applied. No migration, reset, reseed or manual account edit was performed during this review.
- The prior closure baseline shows no changes to original identities, practice memberships, clinical ownership or clinical records; the additional `trusted_devices` and `staff_invitations` tables explain the differences. This is not a reconstruction of the missing original pre-migration comparison.
- Claude's old-password rejection and full browser matrices have not been independently reproduced in this review. The Phase 1E.3 report itself records that the staff old-password attempt lacks a failed-login audit; a changed salted hash alone does not establish that the previous password was rejected.

## Authorization correction

The invitation create endpoint replaces pending invitations for the same practice/address. Previously, an admin could submit an admin invitation to replace a pending owner invitation, implicitly revoking the owner invitation despite the explicit revoke/reissue ownership checks.

`StaffInvitations::create()` now checks the ownership permission before replacing an owner invitation inside the transaction. The new isolated regression test reproduced the issue (200 instead of 403) and passes after the fix, with the original invitation still pending, no replacement row, and no revocation audit. WAMP was not used for this negative test.

Modified by this review: `app/Services/Access/StaffInvitations.php`, `tests/Feature/StaffInvitationTest.php`, and this document. Other working-tree changes belong to the existing handoff and were preserved.

## Verification

- Existing focused invitation/proxy/trusted-browser suite: 28 tests / 414 assertions passed before the correction; new targeted authorization regression: 1 test / 6 assertions passed after it.
- Full post-fix regression: **292 PHP tests passed / 4,649 assertions**, zero failures (232.21 seconds). `git diff --check` passed; Git's existing CRLF normalization notices are informational.
- Frontend: 102 passed, zero failed. Vite build and Blade cache passed.
- PHPUnit configuration forces `APP_ENV=testing`, SQLite `:memory:`, and an empty DB_URL. Production-like negative cases remain isolated from WAMP.
- `seve:security-check` confirms direct local edge mode, development invitation mode, unapproved/disabled production mail, and the remaining hosting/HTTPS/secrets/backup/monitoring/database/AI readiness blockers.
- Chrome redirects a guest request for `/en/practice/team` to `/en/login`. Real owner/admin team-page, invitation issuance, activation, and responsive browser QA await an authorized signed-in session. No current credentials were guessed or reset.

No external mail was sent, and no production settings or deployment infrastructure were changed. Do not mark Phase 1E.4 complete from automated tests alone.

## Real Chrome update — 14 November 2026

- Signed in through the normal form using the established fictional admin QA credentials. `/en/practice/team` loaded as Morgan Admin. The member list includes the owner as read-only, and the invitation role selector was opened visually: only Practitioner and Administrator are offered; Owner is absent.
- Inspected real admin Team rendering in FR/EN at Chrome responsive widths 1440, 768 and 390. The inspected member cards, header gutters and English invitation form fit without visible page-wide horizontal overflow. At 390 the menu opened and its language switch navigated from EN to the same FR Team route. No application console messages were visible in the open default-level Console during those checks; Chrome separately indicated browser Issues. Pending invitation actions, long pending-email content and the complete French invitation form remain unverified because there are no pending invitations yet. This is partial responsive evidence, not full matrix closure.
- The real database connection passed. Existing counts now include three patients and four consultations, compared with two/three in the earlier historical baseline; these were present before today's QA and were not altered. No old baseline was reconstructed, and no clinical changes were made during this session.
- Admin logout succeeded normally. Chrome was restored from DevTools to the regular `/fr/login` page for the user to sign in as the existing fictional owner. The owner's privately changed password is not known and was not guessed or reset.
- Still pending: owner access, the real owner-invitation replacement regression, invitation issuance/activation/single-use/revoke/reissue, new practitioner membership/profile/MFA/practice isolation, and the remaining header/Team responsive cases. No invitation or account was created in this browser session; no external mail was sent. No implementation fix was needed during these inspections, so the recorded post-fix regression remains the latest run.

## Real Chrome update — 16 November 2026

- The user completed normal local password recovery privately and signed in as the existing owner Camille Bernard. Owner `/en/practice/team` renders with team controls. No database password edit, credential guess or MFA disable was used.
- One owner invitation for the fictional closure QA address was created through the Team UI. The next observation found the development-link response already displayed, so it was not submitted again. Read-only MySQL verification confirms one pending Owner invitation in practice 1, delivery `development_link`, a 64-character token hash, zero User/membership/profile rows for the invitee, one creation audit and zero revoke/accept audits. The GET listing no longer exposes the one-time link. No external mail was sent.
- A new current browser-QA baseline was captured before invitation issuance, without overwriting prior baselines. It stores original IDs and row hashes; user security metadata is excluded from the identity comparison. All pre-existing baseline identities, memberships and clinical rows remain unchanged after invitation creation.
- Owner logout and the established fictional admin login succeeded through normal forms. The admin listing shows the Owner invitation without revoke/reissue controls. A same-address Administrator invitation is prepared in the unsent form; submission is awaiting the required action-time confirmation. The real replacement denial is not yet marked PASS.
- Remaining acceptance/MFA/single-use/revoke/reissue, isolation and responsive checks remain open. Phase 1E.4 is not closed.

### Owner-invitation replacement regression — PASS

After explicit action-time confirmation, the fictional admin submitted the normal Create invitation form with the existing pending Owner invitation's address and role Administrator. Real Chrome returned **403: This action is unauthorized**, with no success message. Read-only MySQL verification afterwards confirms the same invitation ID remains Owner/pending, still one creation audit, zero revocation/acceptance audits, and no User, membership or practitioner profile for the invitee. All pre-existing browser-baseline rows remain preserved. The normal Practitioner invitation is prepared separately and awaits its action-time confirmation; no additional invitation has been submitted by this test.

### Practitioner invitation — creation PASS, activation pending

After its separate action-time approval, the admin created the fictional Practitioner invitation through the normal form. MySQL confirms one pending Practitioner invitation in practice 1, the intended profession, development-link delivery, a 72-hour expiry and hash-only token storage. Total creation audits are two (Owner and Practitioner), with zero revocations/acceptances; no User/membership/profile yet exists for the new practitioner. All original browser-baseline rows remain preserved. The response explicitly says Development only and No email was sent; the raw link is not included here.

A fresh Incognito activation form shows the correct practice and fixed invited email. To exercise required MFA without changing `.env` or the normal development server, a temporary Laravel server on loopback port 8001 uses process-scoped `STAFF_MFA_REQUIRED=true` and its corresponding local APP_URL, sharing the existing WAMP database. This is a QA runtime only, not another database or deployment. The user is choosing the password and submitting activation privately; pre-enrollment clinical blocking and post-enrollment access are still unverified. The temporary server must be stopped after QA.

### Practitioner activation and pre-MFA restriction — PASS

The user submitted activation privately in Incognito. Read-only MySQL checks confirm the invitation is accepted, exactly one User for its address, exactly one active Practitioner membership in the invitation's practice, exactly one active Practitioner profile in that same practice, email verified, and exactly one acceptance audit. The user supplied the password; no credential appears in this report. Pre-existing baseline rows remain preserved.

On the temporary MFA-required QA runtime, a direct browser request for `/en/nutritionist/patients` redirected to `/en/account/security` before enrollment. Current-password confirmation/setup and Sign out remain available, while clinical content is absent. This verifies the conditional MFA requirement using real Chrome and WAMP; it does not claim the normal port-8000 development configuration requires MFA. Enrollment and recovery-code acknowledgement are now being completed by the user with their own test authenticator. Post-enrollment access and remaining lifecycle tests are still pending.

### Practitioner MFA, clinical access and single use — PASS

The user completed enrollment and acknowledgement privately. MySQL confirms MFA and recovery acknowledgement, with the invitation still accepted once. In the same MFA-required QA runtime, real Chrome then opened the practice-1 patient directory as the invited practitioner. There is no patient fixture in another practice in the existing database; the isolated cross-practice tests remain the negative-case evidence, as permitted by the closure checklist. No fixture was added merely for a negative test.

After normal logout, reopening the accepted activation link in the signed-out Incognito context displayed Invitation unavailable. MySQL still shows exactly one User, one correct active membership, one correct active practitioner profile and one acceptance audit. Existing baseline rows remain preserved.

### Additional real responsive inspection — 16 November 2026

- Clinical patient-directory and enrolled account-security headers inspected in FR/EN at 1440, 768 and 390 pixels: logo/menu gutters and controls fit; no visible page-wide horizontal overflow. Clinical mobile navigation opened and switched EN to the same FR route. Security mobile marketing navigation opened and switched FR to the same EN route. Only the enrolled, secret-free security page was captured.
- Public login inspected in FR/EN at all three widths: logo/menu gutters, form and visible controls fit without visible page-wide horizontal overflow. The English mobile menu opened with contained language controls; French route rendering was inspected directly. No unexpected application messages were visible in the default-level console during these inspections; this is not an assertion about filtered/hidden browser messages.
- No application implementation was changed during these checks. Patient-portal headers, the rest of the pending-invitation Team matrix, lifecycle and existing-email browser checks remain open. A separate fictional lifecycle invitation is prepared in the admin window and awaits its action-time creation approval.
- The temporary port-8001 MFA-required server was stopped after the MFA and header checks. Normal development continues on port 8000; `.env` was not changed. The private browser is now on the existing patient login route for the remaining patient-portal header QA.
- The user approved lifecycle fixture creation. The pre-submit MySQL check still shows only the original two invitations; the lifecycle invitation has not been created. Chrome repeatedly reported user input and a minimized admin window during restoration, so automation paused before submission. This approval remains valid for the prepared action. The patient window's last observable document was still the login page, so authenticated patient-header QA is not yet verified despite the user's sign-in report.

### Lifecycle fixture created — reissue pending

After Chrome was restored and idle, the already-approved lifecycle invitation was submitted once through the normal admin form. MySQL confirms invitation 3 is Practitioner/pending in practice 1, with development-link delivery and hash-only token storage; no User, membership or profile exists for its address. Total creation audits are three, with one acceptance (the previously activated practitioner) and zero revocations. All original baseline rows remain preserved. The original lifecycle link is retained only in the UI automation session, not in this report or source files.

The listing's specific Create new invitation link action is prepared for the lifecycle fixture and awaits its own action-time confirmation. Reissue and revoke have not yet been claimed successful. The patient Incognito window was rechecked and remains on `/en/patient/login`; its existing fictional email was filled for the user to complete privately. The patient dashboard has not yet been verified.

### Lifecycle reissue — PASS

After its explicit approval, the normal admin reissue button generated a different development link. MySQL confirms original lifecycle invitation 3 is revoked and replacement invitation 4 is pending in the same practice, with no User/membership/profile created. Creation audits increased to four and revoke audits to one; acceptance remains one (the earlier practitioner).

In the signed-out Incognito context, opening the old lifecycle link returned Invitation unavailable. Opening the replacement link displayed the correct practice, role, fixed invitee address and activation form; it was not accepted. Revocation of the pending replacement is prepared and awaits its separate action-time confirmation. The patient window is still not independently confirmed authenticated; its last visual inspection showed a blank password field at patient login.

### Lifecycle revocation — PASS

Browser automation resumed after the approval-review usage-limit interruption. The previously approved revoke request first encountered an expired admin session and redirected to login without changing the invitation. The established fictional admin signed back in normally, then the same pending replacement was revoked through its specific Team button. Chrome confirmed Invitation revoked. Its link no longer works.

In a new signed-out Incognito window, opening the saved replacement activation link returned Invitation unavailable. Read-only MySQL confirms lifecycle invitations 3 and 4 are both revoked, with no User/membership/profile for that address. Creation audits remain four, revocation audits are two, and acceptance remains one. The original owner invitation is pending; the activated practitioner remains verified, MFA-confirmed and recovery-acknowledged. All original browser-baseline identities, memberships and clinical rows are preserved. No manual row edits or external mail.

The existing-email negative test is now prepared for `admin.qa@example.test`, awaiting its separate action-time confirmation. Patient account 13 is active and still linked to the same active patient portal row, but its latest successful login/audit remains 13 November; no current authenticated patient browser session can yet be claimed. The private login form is open with its fictional email filled, awaiting the user's current password. Full Team/patient responsive closure and final milestone completion remain pending.
