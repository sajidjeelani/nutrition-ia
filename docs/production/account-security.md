# Account security and transactional email

Phase 1E.3, 12 November 2026. Development implementation; not a production approval.

## Identity architecture

The existing Laravel web/session guard, localized Blade forms, actor separation, active-account checks, practice selection, practitioner/patient context and policies remain authoritative. Fortify 1.42 supplies its standard Google2FA provider, recovery-code generator, encrypted storage semantics and local QR renderer. Its routes are disabled in the application provider. No starter UI, passkey feature, API token architecture or new clinical feature is enabled. Fortify's standard dependencies include passkey/WebAuthn libraries but they are not exposed by this integration.

`config/mfa.php` defaults staff MFA and verified-email requirements on outside local/testing. ProductionSafety rejects deployments that switch either requirement off. Enabled MFA is enforced even locally: a remembered login is not sufficient without the session's second-factor proof, except on a browser the user chose to trust (see Trusted browsers). A password reset does not remove the second factor. Patient MFA is deferred; staff and patient recovery validate mutually exclusive actor relationships server-side.

Account → Security requires a recent current-password confirmation, bound to the current password, encrypted MFA fields and email. Generate setup → scan local QR or enter manual key → valid TOTP → encrypted eight-code recovery set → one-time display → acknowledgement. Merely generating a secret never enables MFA. Setup keys are not displayed after confirmation. Recovery-code regeneration and disabling require both recent password confirmation and a fresh TOTP or unused recovery code. Changing the recovery set invalidates other sessions' existing MFA proof. The current session must acknowledge its new codes.

Password-confirmation lifetime: 15 minutes. Pending first-factor login: 10 minutes. Failed challenge responses are generic; separate bounded rate limits protect challenge, confirmation, setup, regeneration/disable, reset submissions and resend. TOTP replay resistance uses Fortify's cache-backed provider; production needs a shared secure cache across app instances. Recovery consumption locks the user row and commits with required audit. A failed critical audit rolls back and prevents authenticated challenge completion.

When required, central StaffSecurity redirects unverified staff to verification and staff without confirmed MFA/proof/acknowledgement to enrollment/step-up. Only identity setup/verification/help and POST logout remain available. Their controllers independently check active staff eligibility. Clinical, team and audit policies are unchanged.

## Trusted browsers

After a successful challenge or step-up with "Trust this browser" ticked (default), the browser receives a random token in an encrypted, HTTP-only, SameSite=lax cookie (`seve_trusted_device`, path `/`, session domain/secure settings). `trusted_devices` stores only the token's SHA-256 hash, the user, a hash of the user agent with version numbers removed, a security stamp (password hash + TOTP secret + email), a short browser label and the expiry. On that browser the password alone completes sign-in, and a remembered session needs no step-up, while the row is unexpired and the stamp still matches. Each use is audited (`security.mfa_trusted_device_used`).

Trust ends on expiry, on any password change or reset, on disabling or re-enrolling MFA, and through "Stop trusting all browsers" on Account → Security (`security.mfa_trusted_devices_revoked`). Recovery-code use or regeneration does not end it. A different browser or OS, a copied cookie in another browser, or another account's token always gets the challenge. At most 10 browsers per user are kept, re-trusting the same browser replaces its row, and expired rows are pruned whenever trust is granted.

`MFA_TRUSTED_DEVICE_DAYS` defaults to 30; `0` disables the feature and hides the checkbox. ProductionSafety rejects values above 30 (`mfa_trusted_device_window_too_long`). This is a usability trade-off: possession of an unlocked, trusted browser plus the password is sufficient for the window. A practice policy or security review may lower it.

## Lost factors

Use one unused recovery code. There is deliberately no email-based MFA removal, impersonation, reset link or support backdoor. If both factors are lost, support must follow a future approved identity-verification process: independent identity evidence, practice-authorized approver, dual control for privileged accounts, bounded documented decision, auditable revocation/session invalidation, supervised re-enrollment and notification. That administrative workflow is not implemented. Do not clear MFA manually as routine support.

## Recovery and verification

Staff: `/{locale}/forgot-password`, `/{locale}/reset-password/{token}`. Patient: `/{locale}/patient/forgot-password`, `/{locale}/patient/reset-password/{token}`. Laravel's database password broker hashes stored tokens, expires them at 60 minutes, throttles issuance for 60 seconds and consumes successful tokens. Generic request responses do not reveal account existence or delivery availability. HTTP submission limits are also applied. Schedule Laravel auth:clear-resets in the reviewed production scheduler to prune expired broker records; no WAMP reset rows were manually deleted for testing. Passwords use the existing 12-character mixed-case/number/symbol policy and hashed cast. Reset rotates remember tokens; existing auth.session password-hash comparison rejects stale sessions. MFA remains enabled. An MFA-pending login is invalidated by a password change.

Verification links are Laravel temporary signed URLs, expire after 60 minutes, and check the authenticated user ID and current email hash. Resends are limited to three per minute. Existing email_verified_at is used. Successful secure patient-invitation activation marks that new account verified because possession of its unexpired, single-use invitation is the email-possession proof. No redundant verification mail is sent. Patient email changes remain deferred and will need a fresh proof.

All account links use an independent UrlGenerator rooted at configured APP_URL, not the request Host or forwarded headers. Production rejects other hosts and requires HTTPS. Authentication pages have no-store/private, no-referrer, CSP, DENY and nosniff. Setup/recovery codes are not placed in browser storage, session flash, query strings, application logs or audit. Codes are excluded from validation old-input flashing. Switching language after a one-time code POST returns to security settings; codes are not replayed. If the display was lost, regenerate rather than retrieve the old set.

## Mail boundary and local capture

`AccountMail` accepts only fixed account-message types and sends minimal localized Laravel Mailable templates. Password changed, MFA enabled/disabled and recovery regeneration notices are dispatched after database commit. Delivery failure is bounded-audited and does not undo a successfully committed security change. No clinical model/content is supplied to templates. There is no marketing tracking, image pixel, clinical subject or recovery-code email.

Local/testing always selects the array transport, regardless of MAIL_MAILER, and never connects to SMTP. Local capture stores only the latest message per recipient encrypted under Laravel's application key in private storage. Tokens and bodies are never written to logs. `php artisan seve:mail-preview fictional-address@example.test` exports the latest capture (only within one hour) to a private HTML file; it prints a path, not the link/body. Open that file locally, use its link, then delete the private preview. Do not commit, share or publish captured messages. Automated tests use mail fakes/array and prohibit stray HTTP.

Production/staging account email is disabled unless ACCOUNT_MAIL_ENABLED=true, MAIL_PROVIDER_STATUS=approved, provider is explicitly scaleway or brevo, sender is valid/verified, SMTP host/username/password exist, transport is SMTP, scheme is smtps and canonical URL is HTTPS. MAIL_URL overrides are rejected to prevent bypassing the checked fields. No log/failover fallback and no automatic switch between providers. Configure reviewed SMTPS port (Scaleway supports 465/2465), CA verification, bounded network timeouts and restricted credentials. No credentials were added locally. Failed delivery gives a generic user response; support/operations must monitor bounded failure events.

Patient portal invitations remain development-link-only or disabled outside development. Staff invitations (below) are the only invitations that may be emailed, and only once every production gate passes. Both kinds of invitation link use the canonical link builder.

## Staff onboarding (Phase 1E.4)

Two separate channels:

- **Development direct onboarding** (local/testing only): the existing "Add team member" form creates a fictional account with a temporary password. It is labelled as development-only and is refused outside local/testing.
- **Invitations** (Practice → Team → "Invite a team member"):
  - The `staff_invitations` table (migration 000009) stores the name, email, role, optional profession and registration number, invitation language, expiry and status (`pending`, `accepted`, `revoked`, `expired`), plus how it was delivered and who sent it. It never stores the raw token.
  - The token is 32 random bytes, hex-encoded. Only its SHA-256 hash is stored. The raw token exists only in the link.
  - Expiry is `STAFF_INVITATION_HOURS` (default 72), set in `config/team.php`.

`StaffOnboarding::mode()` decides which channel is available:

- `development`: local/testing with the development sender. The link is shown once, in the page body, under a "Development only" label. It is never flashed to the session, written to logs or audit, put in browser storage, or stored in the database.
- `email`: every production gate passes. That means approved and enabled account mail, a verified sender, complete SMTPS configuration, an HTTPS canonical URL whose host matches `PRODUCTION_CANONICAL_HOST`, staff MFA required, and a valid edge configuration.
- `unavailable`: everything else, which includes today's production configuration. Team shows "Invitations unavailable", a forced POST returns 503, and nothing is created. No link is ever shown to a production administrator as a workaround.

Delivery is synchronous, and the email is sent last inside the invitation transaction.

- If sending fails, the invitation rolls back and `team.invitation_delivery_failed` is audited. The administrator sees an error rather than a fake success.
- If sending succeeds but the commit then fails, the delivered link simply 404s.
- Delivery is deliberately not queued: a queued job would store the bearer link in the jobs table. A future queue or outbox design must keep the token out of persistent storage, for example by issuing it only when the job runs.

Roles:

- Owners may invite owners, admins and practitioners.
- Admins may invite admins and practitioners, but cannot invite, revoke or reissue owner invitations.
- Practitioners cannot manage the team.
- The role comes only from the validated form field, and the practice always comes from the actor's current practice.
- Invitation creation and reissue are throttled per user (5/min) and per practice (30/h).

Revoke and reissue:

- **Revoke** works on pending invitations.
- **Reissue** ("Create new invitation link" locally, "Send a new invitation" when email is enabled) replaces any pending invitation for the same address in the practice. The old link stops working.
- Invitations from another practice return 404.

Acceptance at `/{locale}/team/activate/{token}`, guest only, no-store. It runs in one transaction that locks the practice, then the invitation row, and re-validates:

- the token, its status and its expiry;
- that the practice is active;
- that the inviter is still an active member who may grant the role.

It then:

- creates the user with their chosen password, using the 12-character policy;
- sets `email_verified_at`, because possession of the single-use emailed link proves the mailbox, as for patient activation, so no redundant verification email is sent;
- creates the active membership, and a practitioner profile for practitioners or when a profession was given;
- marks the invitation accepted and audits `team.invitation_accepted`.

The new session lands on MFA setup. Where staff MFA is required, `StaffSecurity` blocks clinical and team routes until MFA is confirmed. A second acceptance of the same link, or acceptance after revocation or expiry, fails.

**Existing accounts:** if the invited email already belongs to any Sève account, creating the invitation is refused, and so is accepting it (409). An existing account is never attached to another practice by email match. Multi-practice membership for an existing account needs a future controlled support procedure.

Audit vocabulary: `team.invitation_created`, `team.invitation_revoked`, `team.invitation_accepted`, `team.invitation_delivery_queued` and `team.invitation_delivery_failed`. No token or email body is recorded.

## Provider review: NOT PRODUCTION APPROVED

Scaleway TEM remains the preferred candidate. Its [current privacy policy](https://www.scaleway.com/en/docs/transactional-email/reference-content/data-privacy/) states France/Paris processing, no tracking pixels/link rewriting or AI training. Bodies are deleted after delivery/hard bounce or 36-hour soft-bounce failure; spam/blocked-domain exceptions are 72 hours/15 days and encrypted backups seven days. Sending metadata persists while a domain is active, which needs an explicit retention decision. SMTP/API, scoped IAM credentials and SPF/DKIM/DMARC are documented there. Recipient mail-server storage is outside the provider's control. These statements are provider claims to validate contractually, not an application compliance certification.

Brevo remains the fallback candidate, not automatic fallback. Its [retention documentation](https://help.brevo.com/hc/en-us/articles/4415743225746-Configure-a-custom-retention-period-for-your-transactional-logs-and-email-previews) describes indefinite default logs/previews and configurable retention. Before approval require EU-hosting/subprocessor and DPA review, bounded transactional-log retention, disabled previews before sending, unnecessary tracking off, SPF/DKIM/DMARC and minimal security content. Review any historic previews separately because disabling previews is not retroactive.

Neither provider is approved, provisioned or purchased. Procurement, DPA/privacy/security/retention review, DNS/sender validation, production secret management and an operational delivery test must precede enabling mail. No real email was sent. The earlier hosting/HDS/backup/AI blockers remain; this milestone does not certify GDPR/HDS compliance or authorize production use.

## Local QA

Use existing fictional practitioner identities; never replace owner/patient IDs. Leave local enforcement off unless deliberately testing the gate. With your own test authenticator: enroll, save codes, acknowledge, logout, challenge with TOTP, logout/challenge with one recovery code, verify replay denial, confirm password and regenerate. Keep the factors under your control. Do not paste secrets into issue reports.

Request staff reset through the local form, export its private capture, follow the link, submit a strong new password manually, verify old password fails and new password still requires MFA. Repeat patient recovery separately; confirm portal actor separation. Verification capture can be generated from the notice page and followed while signed in. Check FR/EN at 1440/768/390 for setup, QR, recovery display, challenge, forgot/reset and verification notice.

Computer Use skill restricts in-app security-setting changes and the final password-change submission; those manual actions require the user. UI inspection is separate from automated SQLite tests. Record which browser steps actually ran; do not infer browser completion from tests.
