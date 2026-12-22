# Security operations foundation

## Configuration and sessions

Local/testing HTTP remains supported. Outside those environments the HTTP middleware returns a generic 503 for unsafe configuration: debug enabled, non-HTTPS APP_URL/request, insecure/non-httpOnly/unsafe-sameSite cookie, array/cookie session driver, enabled development routes/sender/mock, disabled audit or public/hot. Presence of known @example.test fictional identities (or an unavailable identity inventory) also fails closed. This is a request-time gate, not a deployment readiness certificate. Console diagnostics and additive migrations remain usable.

```
php artisan seve:security-check
```

The command is read-only and prints configuration categories and fixture presence, not APP_KEY, passwords, credentials or tokens. Local development warnings are expected and exit successfully; unsafe production diagnostics exit unsuccessfully. A real production process must remove fictional fixtures through a separately reviewed deployment/data procedure, configure a real sender when implemented (currently disabled), HTTPS and server-side sessions. No cleanup/reset of development records is performed here.

Laravel password hashing/policy and regeneration are retained. Idle session lifetime defaults to 120 minutes, httpOnly true, SameSite lax; secure cookies default on outside local/testing. Configure TLS termination and narrowly trusted proxies so Laravel correctly sees HTTPS; do not trust arbitrary forwarding headers. SESSION_ENCRYPT and restricted/encrypted session storage require a deployment decision. Password-reset/email infrastructure and MFA are not implemented. No APP_KEY rotation occurred.

## Headers and script inventory

SecurityHeaders returns random server-generated X-Request-ID (ignores supplied values), nosniff, no-referrer, DENY/frame-ancestors none, camera/geolocation disabled and same-origin microphone permission policy. Authenticated responses are private/no-store. Public Vite/static files remain served outside this middleware and need host-level asset/cache headers. Production HTTPS responses include HSTS; deployment must independently verify proxy/TLS settings.

CSP permits self-hosted scripts, no unsafe-eval and no executable inline scripts. Existing application/json script blocks carry escaped inert configuration; no nonce is necessary for executable code. style-src unsafe-inline remains deliberately necessary for existing Bootstrap positioning and dynamic style attributes/progress; no frontend rewrite was performed. Local Vite HTTP/style/font/script and WebSocket origins on localhost/127.0.0.1 port 5173 are allowed only locally. A different development port requires a deliberate policy adjustment. Production permits no Vite hot origin. CSP is a mitigation, not proof of XSS absence.

## Audit policy

AuditLogger is the only event construction service. config/audit.php bounds actions. References, actor ID/type, practice/patient ID, server time, request ID, coarse browser family and keyed HMAC IP are retained; failed login adds a keyed normalized-email HMAC. No clinical bodies, passwords/hashes, cookies, token values or arbitrary metadata are accepted. HMAC identifiers remain personal data; SECURITY_AUDIT_HASH_KEY may be configured separately; fallback APP_KEY is not changed. Key access and rotation/retention need operational review.

Critical HTTP mutations (clinical saves/approvals, check-ins, consent, portal access/activation, account/team/practice changes and login success) execute under an outer database transaction that includes required model-observer/explicit audit events. Provider generation is excluded because it does not persist clinical state. Failure rolls back both clinical writes and success events. Same request/action/resource/actor is deduplicated; separate requests are separate events. Re-saving identical models may produce no changed-state event.

Detail-page clinical access and patient home/progress use best-effort audit; the document editor also logs loaded stored documents. Root consultation saves log the consultation reference; child text/section/ingredient bodies are not logged. Explicit annotation deletion logs a saved-change reference. Ordinary static assets are not audited. Logout always clears access even if its best-effort audit fails. Failed logins are best-effort; unknown identity failures have no inferred practice and are not exposed by the practice-wide UI. Auditing is not a complete network/security monitoring system.

Owner/admin Security Activity is practice-scoped, with date (UTC), actor-reference and bounded-action filters. It selects only factual table columns; no metadata, names, IP hashes or raw agent text reaches the view. Ordinary practitioners and patients are denied. No global administration audit feature is added.

AuditEvent model update/delete is prohibited. Maintenance query-builder pruning and privileged SQL can still alter rows. Production needs restricted roles, separation of audit retention privileges, reliable storage/monitoring and potentially immutable external collection. An audit outage affecting ordinary reads logs a fixed sanitized failure. Critical write outage returns 503 rather than claiming success.

## Logging and files

All application Log calls use SafeLog; only fixed messages, bounded HTTP status/stage and request correlation survive. Exception reporting suppresses raw message/SQL/body/trace logging. Local debug screens remain a developer convenience; production debug is refused. Existing logs are not retrospectively scrubbed; restrict/rotate them under an approved policy. No remote log/telemetry provider is introduced.

TemporaryAudioCleanup covers ordinary responses, rejected requests and streamed response callbacks, with request/shutdown best effort. Controller finally cleanup remains defense in depth. Raw audio is not stored under public/ or application persistent storage and has no predictable download URL. Hard process kill/power loss still requires OS temporary-file cleanup. FFmpeg input/output stays piped, output and duration bounded; no arbitrary input URLs.

## Consent and printing

For stored consultations, practitioner POST records audio_recording authorization (explicit unchecked acknowledgement) or withdrawal. Consultation/practice/patient ownership is constrained by a composite FK. Latest history determines current permission; withdrawal keeps evidence and requires a new record before further capture. Timestamp and practitioner reference are displayed; withdrawal actor is also captured in audit. This is a practitioner statement under practice policy, not blanket GDPR consent. Existing transcripts/manual documentation remain accessible.

The browser checks current server authorization before microphone start/resume, and the stored audio endpoint checks again before provider processing. Existing local recording acknowledgements remain unchecked. No microphone/provider call is needed to verify authorization availability. Ongoing recording stops on page departure; withdrawal in another tab blocks subsequent start/resume/upload, not an instantaneous remote shutdown of an already running capture. Practices need an operational stop-recording procedure.

Stored approved document application print buttons first POST an audit event; failed audit prevents printing. The active document is rechecked after that request to avoid printing a different selection. Patient DTO/type allowlists and patient-copy exclusions remain. Browser-native Ctrl+P/screenshots/copied content cannot be audited as confirmed downloads; an application print-preview event proves neither completed printing nor delivery.
