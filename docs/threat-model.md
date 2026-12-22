# Sève application threat model — Phase 1E.1

Technical review, 12 November 2026. Fictional development data only. This is not penetration testing, certification or a complete DPIA.

## Assets and trust boundaries

Patient identity and health information; transcripts, reviewed documentation, nutrition plans, goals, check-ins and clinical documents; credentials and sessions; invitation tokens; provider credentials; audit references and backups. Browser → same-origin Laravel web/CSRF boundary → authenticated staff or patient resolver → practice/patient policy → MySQL. Selected AI input crosses a separate external-provider boundary. Hosting, support, database administration and backups have privileged boundaries beyond Laravel policies.

## Actors

Patients; practitioners; practice administrators and owners; unauthenticated attackers; compromised accounts; incorrect/malicious cross-practice users; application administrators; external AI providers; hosting/database operators. An owner/admin permission is not automatically a practitioner profile or permission to deliver clinical care.

| Threat | Application mitigation / residual work |
|---|---|
| IDOR, broken access control, cross-practice/patient leakage | Resolved current identities, active membership, scoped lookups, policies, composite foreign keys; isolated negative tests. Privileged DB access remains outside these controls. |
| Session theft, credential attacks | Laravel password hashes, rate limits, regeneration, active-account checks, session authentication, environment-aware cookies. TLS, MFA, monitoring and recovery design remain deployment/product work. |
| CSRF / XSS | State changes use non-GET web routes with CSRF. Blade escaping, text-only DOM rendering, conservative CSP. Browser-native print and copied text cannot be controlled as server exports. |
| Token leakage | Random invitation tokens, SHA-256 hashes in DB, no-referrer activation pages, no raw token logging. Local development link display is unavailable in production. Access logs must redact invitation URLs. |
| Sensitive logs / provider leakage | Bounded audit references, HMAC identifiers, safe log wrapper, no raw exceptions/provider bodies. Provider contractual retention/processing geography remain unverified. |
| Debug / forgotten development routes | Production configuration gate and local/testing-only route guard; diagnostic command. Deployment must run the checks and exclude public/hot and development fixtures. |
| File handling | Bounded audio validation, non-public PHP temporary upload, request/shutdown cleanup, FFmpeg pipes. Hard termination needs OS cleanup; no raw-audio archive/download route. |
| Over-retention / backup exposure | Central policy foundation and manual pruning commands. Clinical durations await legal review. Encrypted backups, restore testing and privileged controls remain unimplemented deployment work. |
| Unsafe exports | Patient DTO/type allowlists and accepted explanations, patient-copy note exclusions, approved document print gating/audit. Screenshots/native print remain possible for authorized viewers. |
| Audit tampering / outage | Append-only model, owner/admin practice scope, atomic critical write + audit, best-effort read audit. Database operators and query-builder access can alter rows; separate restricted roles/immutable off-host collection are required operational controls. |

## Incident assumptions

Audit is evidential context, not proof of a human’s intent or a complete intrusion-detection system. Random request IDs correlate sanitized application events. HMAC IP/email values remain personal data, not anonymized data. Investigations require lawful, restricted access to hosting/security records, retention decisions and incident response ownership. No automated breach notifications are implemented.
