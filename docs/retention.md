# Retention foundation

config/retention.php is the central policy register. Audit: configurable 180-day development default; ordinary security logs: proposed 14-day rotating retention; invitation hashes: 30-day stale-record minimization; session idle lifetime: configured 120 minutes by default. These are development choices requiring legal review, not universal French rules. Clinical records, plans and documents retain nullable durations with legal_review_required and no automatic cleanup.

CNIL recommends bounded logging and balancing investigation needs against personal-data retention. This does not set a universal clinical retention period. [CNIL logging recommendation](https://www.cnil.fr/fr/la-cnil-publie-une-recommandation-relative-aux-mesures-de-journalisation).

Manual commands only:

```
php artisan security:prune-audit --dry-run
php artisan security:prune-invitation-hashes --dry-run
```

Removing --dry-run applies the configured policy. No destructive cleanup schedule is registered. Audit pruning intentionally uses the query builder to bypass the append-only Eloquent interface, and needs a restricted maintenance identity in production. Invitation minimization nulls stale accepted/revoked/expired hashes and long-expired pending hashes; the evidence row remains. Live pending tokens remain usable. Pruning is never automatically run by normal requests.

Phase 1E.6 privacy requests/evidence have null retention with legal review required in the same central register. Short-lived encrypted export artifacts are a separate technical category (1–24 hours); manual `privacy:prune-exports --dry-run` supports safe inventory, followed by explicitly approved cleanup. It never deletes request/clinical/audit evidence. See [privacy operations and data map](privacy-operations.md) for scope, authorization, expiry, orphan cleanup, backup limitations and unimplemented clinical erasure.

Raw audio: PHP non-public temporary file, finally/shutdown best-effort deletion and FFmpeg pipes. A hard kill/power loss requires OS temporary directory lifecycle cleanup; no permanent audio archive is created. Configure and verify OS cleanup before production. Sessions require driver-specific cleanup. Existing single-file logs require rotation/archive cleanup; choosing a daily channel alone does not erase old logs. Provider retention and backups need independent policy/contracts; store:false is not a promise of zero provider retention.
