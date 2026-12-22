# Phase 1E.4 — Production edge and team onboarding hardening

14 November 2026; verification status reconciled 20 November 2026. **Implementation, automated verification and the core real-browser onboarding/security flows passed. Remaining responsive browser checks are incomplete; Phase 1E.4 is not closed.** No deployment, provider provisioning, real email, new clinical feature or compliance claim. Detailed observed evidence and limitations are in the current status section of [phase-1e4-review.md](phase-1e4-review.md).

| # | Topic | Result |
|---|---|---|
| 1 | Baseline | Phase 1E.3 closed: 271 PHP / 99 frontend tests; migrations 000001–000008. |
| 2 | Trusted-proxy design | Laravel's global `TrustProxies` is replaced by `TrustEdgeProxies`, a subclass that reads `config/edge.php` per request. Parsing stays in Symfony/Laravel; no application code reads `X-Forwarded-*`. Platform auto-trust (Laravel Cloud, Forge, Vapor) is disabled. |
| 3 | Trusted headers | `TRUSTED_PROXY_HEADERS`, default `for,proto,port`. `host` is optional; `prefix`, `Forwarded` and AWS-ELB are refused. `for` and `proto` are required. |
| 4 | Spoofing protection | Edge mode off, a missing or invalid list, a `/0` range, or `*` without `EDGE_ORIGIN_PRIVATE=true` → no proxy trusted. Tested: forwarded HTTPS from an untrusted source is still HTTP (production 503); `X-Forwarded-Host` is ignored unless trusted, and a trusted one still meets the canonical-host 400. |
| 5 | Client IP / rate limits | `$request->ip()` is the LB-appended client; client-prepended `X-Forwarded-For` values are ignored. Audit `ip_hash` is the HMAC of that client and no raw IP is stored. Throttles: a spoofed prefix cannot reset the budget, and a second client behind the same LB keeps its own. |
| 6 | ProductionSafety | Edge issues are production blockers. Codes: `trusted_proxies_missing`, `_invalid`, `_wildcard_unjustified`, `trusted_proxy_headers_incomplete`, `_invalid`, `trusted_proxies_without_edge_mode`. Local development needs no proxy configuration. |
| 7 | Proxy documentation | [proxy-and-edge.md](proxy-and-edge.md): topology, rules, canonical host, TLS, cookies, IP derivation and the provider work still required. No OVH or other deployment is claimed. |
| 8 | Header fix | Cause: Bootstrap `.navbar` zeroes `padding-inline` on `.navbar.container`. One shared token, `--shell-gutter: clamp(1rem,4vw,1.5rem)`, is applied below 1400px to `.navbar.container` and the clinical `.workspace-topbar`. No per-page CSS. |
| 9 | Responsive header QA | Rendered through the SQLite test harness and headless Chrome; 390 was measured inside a 390 px frame. Pages: public, staff clinical, Team, staff activation and patient portal, FR/EN, 390/768. Brand at 16 px (390) and 24 px (768), no horizontal overflow; 1440 unchanged (40 px centred margin). Patient portal unaffected (it does not use `.navbar`). Not changed: the clinical search icon overlaps its placeholder start at 390. |
| 10 | Model | `staff_invitations` (migration 000009, additive): public UUID, practice, name, email, role, optional profession and registration number, language, token hash, status (`pending` / `accepted` / `revoked` / `expired`), delivery, expiry, accepted user, inviter. |
| 11 | Token | 32 random bytes, hex. Only the SHA-256 is stored and the model hides it. Tests assert the raw token is absent from the database, audit, session, the directory page and `laravel.log`. |
| 12 | Roles | Owner: any role. Admin: admin or practitioner; cannot invite, revoke, reissue or replace owner invitations (the last was a review correction). Practitioner: 403. Role comes from the validated field; the practice comes from the actor's current practice. The inviter must still hold authority when the link is accepted. |
| 13 | Onboarding split | `StaffOnboarding::mode()` returns `development` (local/testing with the development sender: link shown once, labelled "Development only"), `email` (every production gate passes) or `unavailable`. The temporary-password form remains local/testing only and is labelled "Development onboarding". |
| 14 | Email | `AccountMail::sendInvitation()`, using the existing provider-neutral pipeline, gates and local encrypted capture. Localized `staff_invitation` template: practice name, role, link, expiry, support text. No clinical content and no images. |
| 15 | Acceptance | `/{locale}/team/activate/{token}` (guest, throttled, no-store). One transaction: lock the practice, then the invitation; re-validate token, status, expiry, active practice and inviter authority; refuse an existing email; create the user (12-character policy), the verified email, the active membership, the practitioner profile (practitioner or profession given) and accepted status; audit; then log in. |
| 16 | Email verification | `email_verified_at` is set on acceptance: possession of the single-use emailed link proves the mailbox, consistent with patient activation. No redundant verification email. |
| 17 | MFA after activation | The new session is redirected to MFA setup. Where staff MFA is required, `StaffSecurity` blocks clinical and team routes until MFA is confirmed (tested). Locally MFA is optional, so the redirect happens but is not enforced. |
| 18 | Revoke / reissue | Revoke on pending invitations (a repeat gives 409). Reissue ("Create new invitation link" locally, "Send a new invitation" when email is enabled) revokes the previous pending invitation for the address; old links return 404. |
| 19 | Existing email | Refused on creation (validation) and on acceptance (409 page). Existing accounts are never attached to another practice by email; that needs a future controlled procedure. |
| 20 | Cross-practice | Another practice's admin cannot see, revoke or reissue (404); a non-UUID gives 404; a payload `practice_id` is ignored. |
| 21 | Mail guard | Current production configuration → `unavailable`: Team shows a safe notice, a forced POST gives 503, no rows. Approved-mail production: send last inside the transaction; on failure roll back, audit `delivery_failed` and show a validation error. Not queued: a queued job would persist the bearer link. Provider status unchanged: Scaleway TEM and Brevo **NOT PRODUCTION APPROVED**. |
| 22 | Audit / throttling | `team.invitation_created`, `_revoked`, `_accepted`, `_delivery_queued`, `_delivery_failed`, with no token or body. Limiter `team-invitations`: 5/min per user, 30/h per practice. Acceptance: 30/min GET, 6/min POST. |
| 23 | WAMP | Migrations 000001–000009 applied additively. Original browser-baseline identity, membership and clinical rows are preserved. Real onboarding legitimately added one fictional practitioner account with exactly one correct membership/profile; its verification/MFA metadata persisted. Lifecycle invitation/audit changes were created through normal UI flows. No reset, reseed or manual row edits. The missing historical pre-migration fingerprint remains documented. |
| 24 | SQLite isolation | PHPUnit forces testing, SQLite `:memory:` and an empty DB_URL. Production, negative, race and rollback cases are isolated. |
| 25 | PHP tests | **292 passed / 4,649 assertions**, zero failures, including `EdgeProxyTest` (8) and `StaffInvitationTest` (13). |
| 26 | Frontend | **102 passed**, zero failures (new `header-spacing.test.mjs`, 3). |
| 27 | Build / Blade | Vite build PASS; `view:cache` PASS; `git diff --check` PASS. |
| 28 | Chrome QA | **Core flows PASS on real WAMP:** owner/admin access, owner-invitation replacement denied, practitioner activation, unique correct relationships, verified email, mandatory MFA before clinical access, access after MFA, single use, reissue, revoke and existing-email rejection. Remaining responsive cases below prevent final closure. |
| 29 | Responsive Team QA | Harness matrix passed previously. Real Chrome: English members, invitation rows, long emails, expiry/status, reissue controls and form fields fit at 390/768/1440; French mobile header/members fit. Remaining French invitation/form cases and mobile/tablet revoke controls are not fully evidenced. Public/clinical/enrolled-security header FR/EN matrix passed; authenticated patient header matrix remains pending. |
| 30 | Production blockers | Unchanged from 1E.3 row 32, plus: choose the load balancer and private network, set the edge variables, approve mail before invitations can work, shared cache for throttles, and a controlled multi-practice procedure for existing accounts. |

## Remaining closure work (fictional data only)

1. Finish French Team invitation/form rendering and the missing mobile/tablet revoke-control evidence at 390 / 768 / 1440; confirm basic owner French rendering. Do not infer these from the headless harness alone.
2. Verify authenticated patient-portal headers/navigation in FR/EN at those widths using the existing legitimate patient credential or an already-authorized session. The remembered password did not work; do not reset solely for QA without new user authorization superseding that restriction.
3. Restore the Windows Computer Use helper: the 20 November inventory and one retry failed with native-pipe error 2. No UI action was executed and no alternate automation bypass was attempted.
4. Reconcile final regression/security/migration/build checks as required after any browser-found fix. Latest recorded baseline: 292 PHP / 4,649 assertions, 102 frontend, Vite/Blade/diff checks PASS; not rerun on 20 November because no implementation changed and browser closure is still pending.

Cross-practice negatives retain isolated test coverage: no other-practice patient fixture exists in WAMP and none was added for negative testing. The original pre-migration fingerprint and old-password rejection evidence gaps remain documented. Production mail stays disabled/unapproved; all hosting/legal/provider/secret/backup/monitoring and other production blockers remain.

## Changed files

- Edge:
  - `config/edge.php`
  - `app/Services/Security/EdgeConfiguration.php`
  - `app/Http/Middleware/TrustEdgeProxies.php`
  - `bootstrap/app.php`
  - `ProductionSafety`
  - `SecurityCheck`
  - `.env.example`
  - `docs/production/proxy-and-edge.md`
- Invitations:
  - migration 000009
  - `StaffInvitation` model
  - `config/team.php`
  - `StaffInvitations`, `StaffOnboarding` and `InvitationDeliveryFailed`
  - `StaffInvitationController`
  - `TeamController` (shared `data()`)
  - `AccountMail` (`sendInvitation`, shared `deliver`; no longer `final`)
  - `AccountMessage` (context)
  - `routes/web.php`
  - `AppServiceProvider` (limiter)
  - `SecurityHeaders` (no-store)
  - `config/audit.php`
  - `lang/{fr,en}/team.php` and `identity.php`
  - views `access/{team,activate}`, `mail/account`, `layouts/marketing` (locale alternates for activation)
  - `docs/production/account-security.md`
- Header: `resources/css/app.css`.
- Tests:
  - `EdgeProxyTest`
  - `StaffInvitationTest`
  - `tests/Frontend/header-spacing.test.mjs`
