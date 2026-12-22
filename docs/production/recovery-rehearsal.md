# Isolated recovery rehearsal — Phase 1E.5

Local synthetic exercise only. See [backup proposal](backup-and-monitoring.md), [business continuity](business-continuity.md), [incident response](incident-response.md) and [release procedure](release-procedure.md). **RPO ≤15 minutes / RTO ≤4 hours remain PROPOSED / TO BE APPROVED.** This tiny local logical restore proves neither production RPO nor production RTO/PITR, HA or HDS/GDPR readiness.

## Repeatable safe procedure

Choose two NEW names `seve_qa_recovery_<run>_src` and `seve_qa_recovery_<run>_dst` (suffix after prefix limited to 40 lowercase letters/digits/underscores). The helper requires explicit distinct names; refuses configured primary, `nutrition_saas`, production/staging/other prefixes, unsafe SQL characters, existing schemas, non-local environment, non-MySQL and non-loopback connections. Credentials come from the resolved local connection, never command-line arguments or output. The helper never adopts an existing database.

```powershell
php artisan seve:recovery-rehearse --source=seve_qa_recovery_run_src --target=seve_qa_recovery_run_dst --dry-run
```

Replace run with a lowercase unique suffix. Plan is the default even without `--dry-run`. Inspect the plan and names first, then use the matching installed MySQL client directory:

```powershell
php artisan seve:recovery-rehearse --source=seve_qa_recovery_run_src --target=seve_qa_recovery_run_dst --mysql-bin=C:/wamp64/bin/mysql/mysql8.4.7/bin --execute --cleanup
```

The binary directory above is local evidence, not a cross-host requirement. Uses official `mysqldump` single-transaction logical export and `mysql` stdin restore, with 120-second subprocess limits. No SQL is printed. Credentials exist only in a private temporary client option file, removed in `finally`; no persistent access credential or deliverable invitation is created. POSIX mode restrictions are applied where supported; on Windows verify inherited NTFS access to this private workspace directory before use. This is not encrypted backup storage; fictional data only. Real production copies require the independently approved encrypted custody/access architecture.

The helper creates two schemas, explicitly binds both DB AND an already-resolved Schema facade to the QA source, applies current migrations there, and seeds a synthetic full relationship graph. It never runs development seeders on the primary. All generated user passwords are unusable. Export/checksum → disconnect and drop only the newly owned source → restore into newly owned target → compare every table's row count and deterministic row digest → validate every composite foreign key with anti-join orphan checks. With `--cleanup`, remove owned target and dump after successful validation. Keep only bounded private manifest/inventory evidence. An omitted cleanup flag intentionally retains the target and SQL for restricted inspection, not public download.

All files are under ignored `storage/app/private/recovery-qa/<run UUID>/`, never public or browser downloads/Git. The manifest includes SHA-256, counts/digests, FK count, timestamp and measured restore-plus-validation seconds; no row bodies or credentials. `owned-databases.json` tracks only names created by that execution. Dump checksum is verified across restore. Every schema/DDL target is bounded to validated QA names.

## Failure and explicit cleanup

Stop on failure; the helper reports a bounded stage, not SQL bindings/exception text. Credentials are removed, but owned QA schemas/dump are retained for diagnosis. Before cleanup, read that run's exact ownership manifest, verify local loopback connection and both names against the helper guard, independently compare against the configured primary, and check they are the schemas created for that run. Never infer ownership from a prefix alone. An operator may then issue individually quoted DROP DATABASE statements ONLY for those exact owned QA names, and remove only that run's private SQL after resolving/validating its absolute path under `storage/app/private/recovery-qa`. Update the ownership manifest. No recursive computed deletion and no broad prefix drop. Never drop/reseed/restore `nutrition_saas` or any existing development database. This cleanup is authorized only for disposable schemas owned by this rehearsal.

## Observed local evidence — 20 November 2026

Final schema rehearsal (`20261120c`): **PASS, 27 tables, 34 rows, 36 FKs**, exact row digests/counts matched. Includes practices, users, memberships, linked practitioners/patients, consultation/transcript/documentation/consent, plan/day/meal/ingredient/goal, all three check-ins, document/section/literacy, staff/patient invitations, trusted browser and audit record. Empty reset-token/failed-job tables and migration history also round-tripped.

SQL SHA-256: `462711c745b00d2f5ae0a4391e8acf0c6e0a3d0a36c20e476a53543f2d65bc62`. Restore plus integrity validation: **3.105 seconds**. Earlier pre-queue-schema rehearsal also passed (26 tables/33 rows/36 FKs, 3.224 seconds). Source and target, dumps and client credential files were removed after successful checks; private bounded manifests remain locally ignored. First failed attempt found a resolved Schema-facade binding issue; explicit QA binding corrected it. The failed attempt's two owned schemas were separately removed after ownership verification. Primary snapshot comparison passed afterward; no original clinical/security row was altered.

Primary WAMP changes are limited to reviewed additive migration 000010/empty failed_jobs table and its migration-history row. Existing rows are compared separately using read-only SHA-256 inventories before/after. Primary content is never copied into QA. No intentional failure injection against WAMP.

Production still requires representative data size, encrypted base backup/PITR replay, binlog continuity, region/key custody checks, separate restore credentials, isolation/no outbound email or AI, deletion/hold ledger reconciliation, application authorization/read-only checks on restored data, named operators, measured loss/downtime and approved evidence. Rehearse before launch and quarterly/after material changes; replication is not backup.
