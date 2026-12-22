# Continuity and degraded operation

12 November 2026. Design only; targets require business approval and a real restore exercise. See [backup targets](backup-and-monitoring.md) and [incident response](incident-response.md).

| Failure | Intended behavior / recovery |
|---|---|
| AI provider outage/unapproved processing | Existing patients, consultations, saved plans/documents and check-ins remain available. New AI actions fail safely; manual work continues. Operator disables AI and reviews safe failure counts. No automatic alternate provider, synthetic result or silent retry. |
| Email outage (future) | Existing signed-in portal/core access remains usable. New invitation/reset/verification delivery shows pending/unavailable rather than false success; bounded idempotent retry only after delivery-state review. No clinical email fallback. Current production delivery is disabled. |
| Database outage | Clinical reads/writes cannot safely be promised. Show generic unavailable response, protect audit/write atomicity, do not synthesize cached clinical records or queue untracked writes. DB operator restores/fails over under reviewed procedure. |
| Application instance outage | Managed router removes unhealthy instance; restart compatible artifact. Shared server-side sessions/cache required for proposed multiple instances. No local file-session assumption in production. |
| Whole hosting region/provider outage | Recovery owner assesses incident and last valid recovery point, establishes approved isolated France recovery capacity, restores with separate credentials and key escrow, verifies and coordinates DNS/cutover. No unapproved provider or country receives records. A secondary architecture is not automatic active DR. |
| Lost key/backup access | Invoke dual-person escrow recovery. Without keys, encrypted records/copies may be unrecoverable; escalate rather than generate a replacement key and claim restoration. |

Practice continuity communication must clearly state availability, known data-loss window and next update time; no promise of care decisions or emergency response through Sève. Agree practice-side procedures for downtime and later reconciliation before production.

Run a pre-launch tabletop and quarterly restoration exercise, including AI-off operation, provider outage, key recovery and deletion-ledger replay. Record measured time/data gap, owner and approval. Monitoring/on-call coverage, standby capacity contracts and restored-production smoke checks remain deployment prerequisites. No production backup, failover, email or infrastructure exercise has been claimed from local tests.
