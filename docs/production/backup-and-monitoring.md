# Backup, recovery and observability proposal

12 November 2026. No production backup/monitoring jobs run on WAMP. Operational owner: **TO ASSIGN**, alternate: **TO ASSIGN**. All targets below are PROPOSED / TO BE APPROVED by business, practices, legal/DPO and selected host.

## Recovery targets and storage

**RPO ≤15 minutes / RTO ≤4 hours — PROPOSED / TO BE APPROVED** for core clinical records. These are initial architecture targets, not a contractual SLA or measured achievement. Require continuous MySQL log/PITR, monitored recovery-point age, HA node placement, available recovery capacity, preserved keys and a timed full restoration exercise before real-data launch. Budget includes multi-node DB, two app instances, second-site backup storage, support/operator coverage and drills. Replication/HA does not replace recovery from accidental writes.

Preferred OVHcloud architecture requires encrypted base backups plus continuous **MySQL PITR**, with a proposed 30-day bounded recovery window, separate deletion-resistant credentials and an approved second France failure domain covered for activity 6. [OVH backup documentation](https://docs.ovhcloud.com/en/guides/public-cloud/databases/backups) describes continuous MySQL PITR, encrypted on-/off-site copies and an RPO of a few minutes. Confirm exact supported backup locations and selected HA/retention plan contractually; never leave an unreviewed default geography. The [MySQL plan page](https://docs.ovhcloud.com/en/guides/public-cloud/databases/mysql-capabilities) lists 14-day Business/Production and 30-day Enterprise/Advanced retention, so the proposed window requires a matching quote/tier. Clarify base-backup/PITR details before approval. No recovery timing is guaranteed by these catalog statements.

Scalingo fallback is lower operations, but its published MySQL logical backups cannot establish ≤15-minute RPO; require additional validated recovery capability or a formally approved target change before launch. Review its longer logical/manual backup retention against policy rather than assuming a 30-day setting exists. Provider quotation must prove actual geography, key custody, restore access and deletion semantics. Recovery-copy retention is separate from final clinical retention. No WAMP backup job is introduced.

Future object files require version-consistent metadata/object copies and restore order; no files currently need such jobs. Include migrations, artifact identifiers, audit/consent evidence and secret-version recovery references. Keep key escrow independent of backup storage, with dual-person recovery. Protect backups against application credentials/ransomware and log privileged restore/export. No backup to developer PCs or unreviewed overseas storage.

Before launch and quarterly thereafter, plus after major schema/provider/key changes, restore in an isolated restricted recovery environment. Disable AI/email/egress, do not seed fictional users into restored records. Verify ownership/FKs, version/meal identity, approved/read-only plans, check-ins, documents, literacy ranges, audit/consent state, auth isolation and pending deletion/hold ledger. Reapply approved deletions before reconnecting. Record measured RPO/RTO, checksum/count evidence, responsible staff, findings and sign-off; securely expire drill copies. A backup-success event is not a restore test.

## Logging boundaries

| Stream | Contents/access | Proposed retention and control |
|---|---|---|
| Operational application | Existing SafeLog bounded categories/status/request IDs; operator access only | 14 days development default; production period awaits approval. Rotate and export only to reviewed France service |
| Security audit | Existing actor/resource references and bounded action metadata; scoped owner/admin UI, restricted central ops | 180-day development default; review legal purpose/holds before production pruning. Application append-only is not administrator-proof |
| Infrastructure | Host/network/DB metrics and administrative activity, no clinical SQL bindings/body/query tokens | Proposed 30 days hot, final legal/security approval required; separate access controls |

Disable or redact reverse-proxy query strings and health-bearing paths/IDs; log route category and random correlation ID instead. Never collect request/response bodies, prompts, audio, transcript, passwords, invitation links, cookies, Authorization headers or exception message/trace containing bindings. Verify host/PaaS defaults: application SafeLog cannot sanitize infrastructure logs automatically. Error trackers such as Sentry require explicit approval and deny-by-default payload processors; none integrated. Keep audit failures independently observable without logging failed payloads.

## Monitoring and response

| Signal | Proposed initial threshold | Owner/action |
|---|---|---|
| Public /up + external HTTPS availability | Two failed 1-minute checks | Operations investigate; endpoint exposes only status, no runtime details |
| HTTP 5xx | >1% over 5 minutes, adjust for low traffic | Operations correlate safe request IDs |
| DB health/connections/lag | Endpoint failure or connection saturation; see architecture capacity targets | DB operator; failover/restore decision |
| Disk/storage | 70% warning / 85% critical | Capacity owner; investigate growth without content export |
| Backup missing/failure | Failure or latest recovery point older than agreed RPO | Recovery owner immediately; manual verification, never mark success without evidence |
| Scheduler / future queues | Missing heartbeat 5 minutes; stalled queue or oldest job exceeds agreed bound | Operations; bounded retry/idempotency review |
| Certificate/DNS | Renewal failure or <21 days to expiry | DNS/TLS owner; verify all edge/origin paths |
| Auth/audit anomalies | Repeated denied access, unexpected admin actions, audit_storage_failure | Security owner triage under incident procedure |
| AI failures | Sustained provider errors/timeouts | AI off; preserve records; no automatic provider change |

Internal dependency checks must use authenticated, network-restricted operations tooling, not a public verbose route. `/up` is minimal liveness; the existing production safety middleware may return generic 503 if config/identity inventory fails. It does not prove backup validity or all dependencies healthy. Alerts contain service/category/time/correlation only; no patient information. Assign on-call coverage and exercise escalation before launch.
