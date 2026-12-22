# Proposed production architecture

12 November 2026. **DESIGN ONLY / NOT DEPLOYED.** Hosting and legal gates are in [hosting-candidates](hosting-candidates.md). Final domain and budget are unselected.

**Preferred OVHcloud France; fallback Scalingo France.** Target OVHcloud services: TLS/LB, two supervised Linux Nginx/PHP-FPM app instances, private managed MySQL **8.4-compatible HA** tier with encrypted continuous PITR, Secret Manager/KMS and reviewed logs/metrics. Objects remain future/private only. Proposed **RPO ≤15 minutes / RTO ≤4 hours — TO BE APPROVED**, verified by restore exercise. Contract each product/region and activity-5/6 boundary. [Detailed network architecture](network-architecture.md) defines boundaries and break-glass access. Scalingo is the managed PaaS fallback; its MySQL logical backups do not establish the target RPO.

```mermaid
flowchart TB
  Users[Practitioner and patient browsers] -->|HTTPS 443| Edge[TLS router / load balancer]
  subgraph France[Contracted France hosting boundary]
    Edge --> App[Laravel web tier / PHP-FPM]
    App -->|Private TLS / runtime DB user| DB[(Managed MySQL)]
    App -. Future ownership-checked access .-> Objects[Private object storage]
    DB --> Backup[Encrypted restricted backups]
    Objects -. Future .-> Backup
    Secrets[Reviewed secret facility] --> App
    App --> Logs[Safe operational logs]
    App --> Audit[(Bounded security audit)]
    Monitor[Restricted monitoring] --> App
    Monitor --> DB
    Admin[Named IAM users / MFA / restricted access] --> Secrets
    Admin --> App
    Admin --> Backup
  end
  App -. Approved HTTPS egress only; AI off by default .-> AI[Reviewed AI processor]
  App -. Future minimal email only .-> Email[Reviewed transactional mail]
```

## Environments and runtime

| Environment | Data / boundary |
|---|---|
| Local | Current HTTP localhost, WAMP MySQL, file sessions, fictional fixtures; private .env retained unchanged |
| Testing | Forced SQLite :memory:, array sessions, mocked HTTP; negative/rollback tests never target WAMP |
| Staging | Separate host/project, database, keys, IAM and provider credentials; synthetic fictional records only, AI off by default |
| Production | Separately approved France service chain, real identities only, separate secrets and backups, no development routes/fixtures |

Never casually copy production data to local/staging or CI artifacts. Exceptional diagnostic datasets require documented controller/DPO approval, minimization/anonymization validation, access expiry and removal evidence. Masking names alone is not anonymization.

Use a supported, fully patched PHP **8.5** build if available in the selected runtime, otherwise a supported compatible branch after lockfile/extension testing. Composer requires ^8.3 and Laravel ^13.0. [Laravel deployment requirements](https://laravel.com/docs/13.x/deployment) and [PHP support lifecycle](https://www.php.net/supported-versions.php) were checked 12 November 2026; choose the current security patch at release, not the WAMP 8.5.0 build. Preferred runtime is supervised Linux Nginx/PHP-FPM on OVHcloud app instances; Scalingo managed PHP is the fallback. Enable OPcache, restrict writable paths to storage/cache, serve only public/, deny .env/source, disable debug/phpinfo/Xdebug in production. No Kubernetes requirement.

Build Vite assets once from package-lock; deploy hashed assets with the release. Build composer.lock dependencies with no dev packages for release, verify platform extensions (including PDO MySQL, mbstring, intl as required, OpenSSL, fileinfo) and the audio conversion binary separately if AI is later approved. No asset dev server in production. PaaS filesystem is ephemeral: database-backed server sessions/cache must be selected before multi-instance release; file sessions are retained only locally. Existing sessions table supports the proposed DB session driver; test and size it in staging. No production session-driver change has been applied locally.

Future queues need a supervised worker process, timeouts, bounded retries/idempotency and failure monitoring; do not enqueue clinical content into an unreviewed broker. Run one scheduler with locking, heartbeat and explicit approved jobs. Retention pruning remains manual until approved; do not schedule clinical erasure.

## Network, TLS and administration

Only the edge accepts public 443 (80 redirect only). Route to private app listeners; MySQL 3306 accepts only web/approved worker and migration identities over verified TLS. Deny public DB, phpMyAdmin and public SSH/RDP. Named administrators use provider IAM, mandatory MFA, least privilege, restricted VPN/bastion/one-off access with expiry and audit; no shared root. Review support interventions and emergency access.

Choose domain owner/registrar/DNS MFA and certificate-automation owner before release. Enforce canonical host at edge and origin, redirect HTTP to HTTPS, trust only explicit proxy addresses/header set and block origin bypass/forged forwarded headers. Current app HTTPS/HSTS/secure-cookie guard is retained; exact proxy setup is future provider-specific work. No wildcard trusted proxies or hardcoded final domain. Monitor certificate renewal and test headers from outside the edge. Stage HSTS carefully; subdomain/preload policy requires ownership review.

Allow outbound DNS/NTP, selected TLS secret/monitoring endpoints and explicitly approved AI/email endpoints only. Package fetching happens during controlled build. Default-deny unexpected provider hosts; OpenRouter's configurable base URL is development experimentation, not permission for production egress. No silent fallback to an unapproved provider.

Application MFA for owners/admins/practitioners is a **mandatory Phase 1E.3 requirement before real-patient production**, with recovery and session revocation review. It is not implemented here. Provider/admin IAM MFA is independently required.

## Database and secret custody

Private managed MySQL **8.4-compatible**, HA/multi-node production option, utf8mb4, foreign keys and strict mode; verify existing migrations/lockfile in staging. Require certificate/hostname validation and server/user TLS enforcement; mount the CA through the secret facility using existing MYSQL_ATTR_SSL_CA config. Test TLS handshake, rejection of wrong CA/host and private routing before release. Diagnostic CA presence is not proof of transport security. OVH console/API users may be admin-equivalent: create the scoped runtime user through reviewed SQL grants instead of using the control-plane admin identity. TLS being supported does not mean plaintext is refused by default; verify per-user REQUIRE SSL and verified client identity settings. See current [OVH MySQL capabilities](https://docs.ovhcloud.com/en/guides/public-cloud/databases/mysql-capabilities).

Runtime user: only necessary SELECT/INSERT/UPDATE/DELETE on the application schema, no root/GRANT/FILE/DDL/global privileges. Required audit writes remain transactional; append-only application restrictions do not stop a DB administrator. Separate short-lived migration principal supplies reviewed DDL only during release and is revoked afterward. Backups use a separate least-privilege identity. Review slow query instrumentation so SQL bindings/clinical text never enter logs.

Contractually confirm disk/snapshot/backup encryption at rest, key custody, private HA, maintenance windows, failover, backup/PITR support **for MySQL**, capacity growth and export/reversibility. Monitor connections, storage, replication lag, errors and restore points. Initial capacity is a staging load-test decision; alert at proposed 70% storage/80% connections and review weekly. WAMP is not evidence of production security.

Production APP_KEY is generated separately inside controlled infrastructure and escrowed encrypted with dual-person recovery. Never commit/share it or reuse the dev key. Loss can invalidate encrypted sessions/data and prevent recovery; restore testing must include access to required key versions. Rotation needs a planned compatibility/re-encryption procedure, not key:generate during deployment. Current APP_KEY is unchanged.

DB/AI/email/integration keys live in the reviewed OVHcloud Secret Manager/KMS service chain, subject to exact product/region/IAM contract approval. On Scalingo fallback, native app variables alone do not establish vault assurances. Obtain encrypted storage, scoped injection, audit, revocation and backup/recovery proof before approval. Minimize process visibility and protect cached Laravel config, which contains secrets. Separate environment/service keys and restricted emergency copies; no secrets in diagnostics, repository, build logs or developer-shared .env files.

See [backup/recovery](backup-and-monitoring.md), [providers](providers-and-ai.md), [lifecycle](data-retention-matrix.md) and [release checklist](deployment-checklist.md). These are proposed controls pending implementation and evidence, not configuration claims.
