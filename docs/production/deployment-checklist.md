# Controlled release checklist

12 November 2026. **NO DEPLOYMENT AUTHORIZED/EXECUTED HERE.** Each unchecked item blocks launch with real patient data. Release owner, security owner, legal/DPO, recovery owner and practice communication owner: **TO ASSIGN**. Evidence must be retained outside ordinary clinical logs.

## Governance and service chain

- [ ] Qualified legal review of HDS/L.1111-8 applicability and Sève's activity-5 responsibilities; verify current reference/effective date.
- [ ] Selected host/region/SKUs, current certificate validity/annexes, activity allocation including backups and operator, contract guarantees.
- [ ] Signed DPAs, complete subprocessor/remote-access/foreign-law review and approved transfer arrangements.
- [ ] Controller/processor roles, lawful bases, patient information, DPIA/AIPD assessment, approved residual risks.
- [ ] Retention/holds/rights/deletion policies and bounded recovery-copy handling approved.
- [ ] Named incident/on-call/customer contacts, provider escalation and tested response drill.
- [ ] Budget and proposed RPO/RTO accepted; independent security review scope agreed.
- [ ] Mandatory Phase 1E.3 staff application MFA for owner/admin/practitioner and secure recovery implemented/tested before real-patient production.

## Build and staging

Pipeline design: controlled private Git → isolated tests → reproducible asset/release build → synthetic staging → human approval → verified backup + reviewed migration → release/health/smoke checks → monitoring.

This workspace currently has **no Git repository metadata**. Source control/branch protection, access review, secret scanning and reproducible artifact provenance must be established before this pipeline can run. No repository or CI/cloud connection was created here.

- [ ] Pin composer.lock/package-lock, patched supported PHP/runtime, required extensions and FFmpeg if applicable. Review dependency advisories and licenses.
- [ ] Run php artisan test --compact (forced SQLite :memory:), node --test tests/Frontend/*.test.mjs, npm run build; retain results and artifact digest.
- [ ] Build release without dev dependencies; no .env, logs, audio, DB snapshots or real clinical fixtures in source/build artifacts. No public/hot file.
- [ ] Synthetic staging uses distinct keys/DB/IAM; auth/roles/FR/EN/responsive/audit/consent/plan/check-in/document regression passes.
- [ ] Vite/Blade/routes/config caches tested with **target** secrets/environment, not copied from local. Protect cached config as secret-bearing material.

## Infrastructure and release

- [ ] Domain/DNS ownership and MFA, automated TLS renewal alert, canonical-host enforcement at edge/origin; restricted trusted proxies tested against forged headers.
- [ ] HTTPS/HSTS, secure HttpOnly SameSite cookies, debug off, development routes/sender/provider mocks off, fictional accounts absent. No phpinfo/public DB/admin ports.
- [ ] Private MySQL endpoint, validated TLS/CA/hostname, encryption-at-rest evidence, non-root runtime credentials, separate migration principal and maintenance plan.
- [ ] Separate production APP_KEY/key recovery and reviewed secret facility; access limited to named IAM/MFA users with audited emergency process.
- [ ] Shared server-side sessions/cache for multiple instances; invalidation/expiry tested. Workers/scheduler only if explicitly needed/supervised, no unapproved prune jobs.
- [ ] Encrypted backups, region/scope/retention, separate recovery credentials and measured restore drill; agreed RPO/RTO met.
- [ ] OVHcloud preferred: eligible MySQL 8.4-compatible HA/PITR plan, approved France recovery-copy locations, RPO ≤15 minutes / RTO ≤4 hours targets approved and demonstrated. Scalingo fallback cannot silently downgrade these targets.
- [ ] Privacy-filtered infrastructure/app logs, audit monitoring and alert routing; retention verified on actual provider.
- [ ] AI_ENABLED=false initially. No AI production operation until signed provider/model/region/retention/DPA/transfer/security/legal approval and controlled status configuration. Verify disabled 503 and normal record access.
- [ ] Email remains disabled until reviewed provider, minimal templates, SPF/DKIM/DMARC and secure-link tests; no clinical email content.
- [ ] Future files remain disabled until object-storage ownership/private-access/scanning/retention design approved.
- [ ] php artisan seve:security-check reviewed: returns bounded config gaps, never secrets; a green result alone is not compliance/readiness approval.
- [ ] Named human release approval with change scope, maintenance communication, rollback decision owner and safe evidence retained.

## Migration and rollback runbook

Before any production migration, review SQL/backfill/locking/time/capacity, compatibility and a restore point. Prefer additive expand/contract changes with old/new code compatibility and separately approved later cleanup. Rehearse on synthetic staging. Use the short-lived migration principal; reviewed `php artisan migrate --force` only during an approved release. **Never migrate:fresh or db:wipe**, never run development seeders. No migration was needed or run in Phase 1E.2.

Deploy immutable release, inject secrets, build target config cache, activate compatible code, reload workers and verify minimal `/up`, auth/role boundaries, audit, no-store/security headers and safe saved-content flows. Keep AI/email disabled during recovery smoke tests. Monitor 5xx and rollback thresholds.

Code rollback uses the prior compatible artifact. Do not blindly run migrate:rollback: destructive down migrations or writes made by new code can invalidate recovery. For incompatible/schema corruption, stop writes, involve DB/recovery owner, restore a verified copy in isolation, assess post-backup data loss and reapply restriction/deletion ledger before cutover. Document downtime and practice communication. Backup restore is not a zero-loss rollback.

## Current implemented diagnostic configuration

`config/production.php` stores non-secret declarations only: canonical host, region, secret-management confirmation, backup/restore YYYY-MM-DD verification dates and monitoring readiness. Diagnostic treats invalid/future/>90-day dates as gaps; dates/booleans are operator assertions, not external verification. TLS-CA/non-root presence and provider status are checked, not probed. These gaps affect CLI readiness status outside local/testing; they do not take normal local work down or certify infrastructure. Actual HTTP security guard remains separate.

`.env.example` has development defaults and commented production guidance. Real .env, APP_KEY and WAMP credentials remain unchanged. Changing injected AI flags requires config recache and worker reload on every instance. No automatic production deploy, backup job or external service modification is included.

Phase 1E.5 adds the [distributed runtime contract](distributed-runtime.md), [release procedure/private preflight](release-procedure.md), [isolated recovery rehearsal](recovery-rehearsal.md) and [runtime monitoring design](monitoring.md). Apply these alongside this checklist; local checks/rehearsals do not approve production infrastructure or recovery targets.
