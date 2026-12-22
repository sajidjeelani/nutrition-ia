# Runtime monitoring design — Phase 1E.5

No monitoring provider, paid account, cloud resource or alert transport was configured. Complements [backup and monitoring](backup-and-monitoring.md), [distributed runtime](distributed-runtime.md), [network architecture](network-architecture.md), [incident response](incident-response.md) and [business continuity](business-continuity.md). Thresholds/owners below are proposed; assign primary/on-call alternate before launch. No clinical content, identities, bearer links, cookies, SQL bindings, job payloads or exception traces in alerts. Use counts/status/age, route categories and random correlation IDs only. Protect diagnostic access and monitor infrastructure independently of the dependency being measured.

| Category | Bounded signal / proposed initial trigger | Action |
|---|---|---|
| HTTP availability | Public minimal `/up`, two failed 1-minute checks | Check load balancer/app, gate routing on private readiness |
| HTTP errors/latency | 5xx >1% over five minutes (tune low-volume handling), p95 regression | Investigate/rollback compatible artifact |
| DB connectivity | Private SELECT 1 failure/time; pool exhaustion/replica lag via approved infrastructure tools | Stop ambiguous write retries; DB operator |
| Shared cache | Private ephemeral counter probe, memory/evictions, failover/replication age | Auth/limiter/scheduler failure is fail-closed, not local fallback |
| Session store | Private random write/read/delete; bounded session exception count | Restore backend; preserve cookie/security policy, expect reauthentication if lost |
| Queue backlog | Native backend size/oldest age, total failed count; no payload inspection | Alert on growth/age against approved workload SLA |
| Workers | Supervisor process state/restarts plus per-worker loop/heartbeat age | Restart failed worker on approved artifact; future loop heartbeat must be timestamp only |
| Scheduler | `operations:scheduler:last_seen`, age >3 minutes | Check designated process, shared locks, clock sync; TTL five minutes |
| Backups | Last successful backup age / PITR continuity / failure status | Recovery owner investigates; do not trust job-success alone |
| Restore drills | Verified drill date >90 days or material change | Rehearse isolated restoration and retain safe evidence |
| TLS | Expiry <30 days, handshake/certificate validation errors | Renew reviewed edge/DB/Redis certificates, never disable verification |
| Audit storage | Safe audit-failure count/category; independent 503/5xx signal | Critical writes roll back; restore audit storage first |
| Authentication anomalies | Aggregated login/MFA/recovery failures, limiter rejections, new trust/revocation counts | Security owner investigates without user/code/link payloads |
| AI provider | Availability/timeout/rate/error category, approval state | Disable affected generation; preserve existing clinical reads |

Scheduler heartbeat is the only implemented scheduled signal, opt-in and native coordinated. Queue worker/oldest-job heartbeats are a **design**, not an active monitor: there are no approved queued jobs or running production workers. When queue workloads are enabled, deployment approval must include supervisor/heartbeat collection and native queue/failed count probes; avoid `queue:failed` output in public alerts because it can reveal job details. CLI readiness probes backend connectivity and failed storage when `RUNTIME_QUEUE_ENABLED=true`; it does not certify workers consume jobs. Backend access alone never proves processing health.

Private `seve:readiness-check` and `seve:release-check` emit PASS/FAIL labels only and fail on dependency errors. Local mode does not certify production. Public liveness intentionally does not expose infrastructure diagnostics. Protect metric labels from unbounded IDs/paths and apply approved retention/access. Alert routing, paging/deduplication and escalation rehearsals remain operational gates; no third-party communication was sent in this milestone.
