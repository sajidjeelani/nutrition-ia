# Distributed runtime — Phase 1E.5

20 November 2026. Repository foundation only. Nothing has been provisioned or deployed. Read with [architecture](architecture.md), [network architecture](network-architecture.md), [edge controls](proxy-and-edge.md), [account security](account-security.md), [release procedure](release-procedure.md) and [monitoring](monitoring.md).

## Findings and target

Baseline: local WAMP MySQL, file sessions, file cache and limiter, sync queue, no scheduled tasks. Account mail uses the array transport with encrypted private local capture; outbound production mail is disabled/unapproved. Local AI is enabled with development provider approvals only. There are no application queued jobs. Existing MySQL trusted-device records, one-time recovery consumption, audit transactions and membership checks are already shared-database operations.

Target: private load balancer → app A/B/N → shared MySQL and reviewed Redis/Valkey-compatible service. Provider, HDS activity/scope, France geography, private network, TLS, ACL credentials, HA/failure domains and contract remain approval gates. No chosen service/SKU and no Kubernetes. Redis compatibility is a design target, not a tested hosted service.

| Native configuration | Local (unchanged real `.env`) | Reviewed multi-instance target |
|---|---|---|
| `MULTI_INSTANCE` | false | true; false explicitly represents single-instance topology |
| `SESSION_DRIVER`, `SESSION_CONNECTION`, `SESSION_STORE` | file | redis, default, redis (or reviewed Redis store alias) |
| `SESSION_ENCRYPT` | existing default | true; same protected APP_KEY/version on all nodes |
| `CACHE_STORE`, `CACHE_LIMITER` | file | redis, redis; stable namespace shared by all nodes |
| `REDIS_SCHEME` | unused | tls, verified peer/name, injected ACL authentication |
| `QUEUE_CONNECTION`, `RUNTIME_QUEUE_ENABLED` | sync, false | redis, true only for approved workloads |
| `SCHEDULER_ENABLED` | false | true after operational scheduler configuration |

`ProductionSafety` incorporates the runtime contract. Multi-instance file/array/cookie/database sessions, non-Redis cache/limiter, and failover stores are rejected before HTTP routing outside development. The actual session cache-store alias is checked too. TLS, authentication and finite positive timeouts are required for all selected Redis connections, including locks and queue. Native Laravel managers never receive a fallback implementation. Redis cache locks now default to the cache connection rather than a different logical database. Every node must use identical Redis topology, prefixes, session cookie settings, secrets and code/config artifact; separate environments must use separate namespaces/credentials. Avoid flushing a shared cache during release: this can erase security budgets and scheduler/worker signals. Restrict memory, ACLs and eviction policy so security keys are not evicted; capacity and failover testing remain production gates.

## Sessions and failure boundaries

Identity reference, selected practice ID, pending-MFA ID/stamp/expiry, CSRF, password hash, locale and bounded flash/error metadata remain in sessions. Clinical validation previously could flash submitted bodies via Laravel's old-input behavior. Clinical/patient/portal validation now redirects with error bags only; JSON errors retain their normal 422 response. No transcript, plan, document or patient comment is intentionally stored in session. Invalid form fields must be re-entered; this privacy correction does not add draft persistence. Passwords, codes and tokens remain excluded by the existing exception configuration. Raw security links remain restricted to their existing short-lived framework/local capture mechanisms.

Session regeneration at login/practice selection, invalidation/CSRF rotation at logout, `auth.session` password-hash checks, pending-MFA restrictions, active account/membership/patient checks are unchanged. Trusted browsers use hashed MySQL records and encrypted cookies, not file cache. A shared-session outage prevents authenticated processing; native exceptions propagate to the bounded production error response (normally 500, or existing security guard 503 for DB failure). Debug must be off. There is no cookie/file/array fallback. Recovery requires backend restoration; loss of session data means reauthentication. Liveness alone must not route traffic to an unready node.

Cache used by authentication/MFA/limiters/coordination is security-critical: backend errors propagate, never grant an unlimited budget. Performance-only caches may later degrade explicitly if their contents are proven non-authoritative; none is introduced here. Failover to per-node caches is forbidden for security state. Do not repeatedly retry failed clinical writes.

## Limiter inventory

| Surface | Existing native key/budget scope |
|---|---|
| Staff/patient login | Separate prefix + SHA-256 normalized email/IP, five per minute |
| MFA challenge/recovery/step-up | `account-factor`: user ID, pending user ID or IP; five per minute |
| Password confirmation, enrollment, confirmation, management/revoke | Distinct route/prefix/user/IP native throttles |
| Password recovery/reset | Native recovery prefix and route/user/IP budget |
| Verification resend/fulfil | Separate route prefixes; three/ten per minute |
| Staff invitation/reissue | Named per-user minute AND per-practice hour limits |
| Staff/patient activation and patient invitation | Native route/IP or authenticated user limits |
| AI actions | Native route/user/IP throttles, plus existing AI/provider gates |

No keys include a node identity. Laravel `RateLimiter` uses the explicit `cache.limiter` store and supported add/increment operations; no custom counters. Atomic increments share the budget; Laravel's check-then-hit API is not a promise of a mathematically strict ceiling under simultaneous boundary requests. SQLite two-context tests verify shared state, not Redis clustering, network races or hosted throughput. Load/HA tests remain required.

## Queue and scheduler

No existing clinical action or email was moved to a queue. Reset, verification, staff/patient invitation bearer URLs MUST remain synchronous until a separate persistence redesign is approved. Future jobs must contain only bounded non-sensitive identifiers/status; prohibit transcript/document/comment bodies, passwords, bearer links, TOTP/recovery codes and API keys in serialized payloads, exception text or failed jobs. Minimize exception context before dispatch; standard failed-job storage is not a redactor. Review payload/exception security in every future job PR.

The Redis queue is native Laravel, `after_commit=true`, `block_for=5`, retry_after=90 by default. Worker process template: `php artisan queue:work redis --sleep=3 --tries=3 --backoff=10 --timeout=60 --max-time=3600`. Timeout must be strictly below retry_after; supervisor stop grace must exceed the longest approved job. Require a Linux process supervisor with automatic restart, resource limits and bounded stdout/stderr. Retries require an explicit idempotency review; do not use this template to queue/replay clinical writes. `failed_jobs` now has standard Laravel storage (additive migration, InnoDB, restartable after partial DDL). Local sync needs no worker and no Redis. No jobs table is needed for the selected Redis target. Use `queue:restart` after activating compatible code; shared cache distributes Laravel's native restart signal. Review failed-job metadata before any individual retry; never bulk retry blindly.

Only an opt-in privacy-safe timestamp heartbeat is scheduled. Run `schedule:run` once per minute from ONE designated scheduler, with native `onOneServer` and `withoutOverlapping(2)` coordination as protection. All scheduler candidates must share the same cache/lock namespace. TTL is five minutes; readiness fails after three minutes without a tick. No custom locks. Queue heartbeat design uses supervisor process/loop age and backend depth/oldest-job/failed counts, never job contents; no worker heartbeat implementation or worker is claimed because no workloads exist. See monitoring for activation gates.

`security:prune-audit` and `security:prune-invitation-hashes`: **READY BUT NOT ENABLED**. Existing commands support dry-run, but actual execution is destructive; do not schedule or run without approved retention/hold policy and owner. No cleanup was enabled by this milestone.

Framework references: [native cache/locks](https://laravel.com/framework/docs/13.x/cache), [queues and worker deployment](https://laravel.com/framework/docs/13.x/queues), [scheduler coordination](https://laravel.com/framework/docs/13.x/scheduling). Runtime contracts were also checked against the installed Laravel 13 source.
