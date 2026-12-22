# Network architecture — OVHcloud target

12 November 2026. Design only; no provisioning. [Hosting evidence and five-candidate comparison](hosting-candidates.md), [runtime/secret controls](architecture.md), [recovery](backup-and-monitoring.md). Preferred OVHcloud France; lower-operations fallback Scalingo, subject to documented recovery gap.

```mermaid
flowchart TB
  Browser[Practitioner / patient browser] -->|HTTPS 443| LB[TLS edge / load balancer]
  subgraph FR[Selected HDS-covered France service chain]
    LB --> Web[Two Laravel Nginx + PHP-FPM app instances]
    Web -->|Private network / verified TLS| DB[(Managed MySQL 8.4 HA)]
    Web -. Future ownership-scoped access .-> Object[Private Object Storage]
    DB --> PITR[Encrypted continuous PITR]
    PITR --> Copy[Second approved France site / recovery copy]
    Object -. Future backup .-> Copy
    Vault[Secret Manager / KMS] --> Web
    Web --> Audit[(Security audit in MySQL)]
    Web --> SafeLogs[Bounded safe logs / metrics]
    Ops[Named IAM + MFA / restricted admin channel] --> Vault
    Ops --> Web
    Ops --> Copy
  end
  Web -. Approved HTTPS egress only .-> AI[AI processor / default disabled]
  Web -. Future minimal messaging .-> Mail[Transactional email / disabled]
  SafeLogs -. Only if explicitly approved .-> Monitor[Monitoring endpoint]
```

| Boundary | Allowed traffic / constraints |
|---|---|
| Internet → edge | 443 only; 80 redirects to canonical HTTPS; TLS automation/expiry monitoring; no clinical cache |
| Edge → app | Private app listener only, authenticated/restricted origin path, explicit trusted proxy list/forwarded headers; origin cannot be reached directly from Internet |
| App → MySQL | Private vRack/private endpoint and verified TLS; only runtime/approved future workers and time-limited migration principal. No public 3306. HA node/zone and PITR service geography confirmed per SKU |
| App → internal services | Least-privilege IAM to reviewed secret/log/monitoring services; shared DB sessions/cache for app instances; private future queue only after review |
| App → future objects | Private ownership-scoped service, no public ACL; authenticated endpoint or short-lived signed access after policy check; object/metadata backups reviewed together |
| App → AI/email | Explicitly approved endpoint and operation allowlist, TLS, scoped credentials and retention/transfer review. No alternate unapproved provider or clinical email content |
| Recovery tier | Separate IAM/deletion permissions and key escrow; second France failure domain and activity-6 contractual coverage verified. No automatic unreviewed cross-region export |
| Administration | Named IAM/MFA, restricted VPN/bastion/one-off sessions with expiry and intervention audit. No public phpMyAdmin, management SSH/RDP or shared root |

Break-glass: separate emergency identity with hardware-backed MFA where supported, dual-person authorization, just-in-time time-bounded permissions, restricted entry point and recorded incident ID. Alert on use, review every command/intervention afterward, revoke elevation/rotate exposed scoped credentials and test recovery quarterly. Store recovery codes separately under controlled custody; do not add a permanent shared root path. APP_KEY recovery is a separate dual-person procedure.

DNS/registrar administration has its own named owner and MFA; no final hostname chosen. Egress also needs controlled DNS/NTP, certificate checks and build-only package sources. No real patient data in observability. Edge/network controls and TLS rejection/private-route tests must be demonstrated in staging before release; documentation and declared config alone do not enforce these cloud boundaries.
