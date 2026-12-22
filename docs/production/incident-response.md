# Incident preparation and response

12 November 2026. Proposed procedure; not yet staffed/exercised. Contacts: security lead **TO ASSIGN**; alternate **TO ASSIGN**; legal/DPO **TO ASSIGN**; host emergency desk **TO CONTRACT**; practice/customer communication owner **TO ASSIGN**. Maintain numbers and escalation coverage in a restricted operational register, not public repository.

1. Triage signal and affected service/time/tenants with minimal evidence. Open incident ID, assign lead/severity and timeline. Restrict access to evidence; do not paste patient contents, secrets or raw exception logs into tickets/chat.
2. Contain without destroying evidence. Revoke compromised sessions/credentials, isolate affected endpoint/instance, block egress or disable AI as appropriate. Coordinate care continuity and controller instructions. Preserve timestamped audit, sanitized operational and host evidence with chain of custody and legal hold.
3. Establish scope, unauthorized access/exfiltration likelihood, patient/practice impact and provider dependencies. Qualified legal/DPO leads breach-notification assessment and controller communications under applicable obligations; technical staff do not guess legal deadlines or promise no breach.
4. Eradicate cause, patch/redeploy, rotate only affected secrets with compatibility/recovery planning. APP_KEY rotation requires special review; do not blindly regenerate it.
5. Recover using isolated verified restore, ownership/auth/consent/audit checks and deletion-ledger replay. Obtain security/recovery approval before reconnecting AI/email or restoring normal writes. Monitor for recurrence.
6. Record outcome, practice notices decided by legal/controller, recovery metrics, root cause and corrective owner/deadline; exercise improvements.

| Scenario | Initial technical action |
|---|---|
| Account compromise/malicious access | Suspend/revoke affected access, invalidate sessions, preserve bounded auth/audit, review membership and cross-practice attempts |
| Data exposure/database endpoint exposure | Restrict endpoint/network immediately, preserve access evidence, identify impacted records/roles; no live destructive negative testing |
| Lost/leaked credentials | Revoke/replace scoped service key; examine use, check cache/worker propagation; use separately protected key recovery |
| AI/subprocessor incident | AI_ENABLED=false with recache/reload; egress/key restriction for immediate containment; contact provider, scope actual payload/time/model |
| Backup failure | Escalate latest valid point versus agreed RPO, protect remaining copies; validate restoration and communicate risk; never delete last copy to repair job |
| Host/availability incident | Follow continuity plan, keep read/write boundaries explicit, avoid concurrent conflicting restores |

No external incident was reported or simulated against real data here. Provider contacts, legal notification duties/timelines and contractual escalation must be verified and rehearsed before launch.
