# France HDS deployment requirements

**HDS applicability must be confirmed for the actual Sève service and contractual/data flows before production deployment.**

No HDS, GDPR or CNIL approval claim is made. Certification involves the relevant infrastructure, activities and organization; Laravel code cannot confer it. The local WAMP installation is not evidence of certified hosting or encryption at rest.

## Reference status — checked 12 November 2026

Use the [ANS HDS framework and resources](https://esante.gouv.fr/produits-services/hds) and [ANS v2.1 evolution guidance](https://esante.gouv.fr/actualites/referentiel-hds-v21-les-evolutions-anticiper-des-maintenant). The current ANS page links a [v2.1 document labelled “post concertation”](https://esante.gouv.fr/sites/default/files/media/document/R%C3%A9f%C3%A9rentiel_certification_HDS%20-%20FR%20-%20V2.1%20-%20post%20concertation.pdf). ANS guidance emphasizes contract transparency about transfers and third-country laws, including remote access. Its page still describes a planned publication and transition timetable. Verify the final binding publication, applicable version, dates and certification scope with counsel/certifier at deployment; this repository does not resolve that status or reproduce the standard.

## Deployment decisions to verify for this architecture

| Area | Evidence required before deployment |
|---|---|
| Hosting scope | Certificates and exact covered services/activities for physical infrastructure, application platform, database, storage, administration/operation and backups; assess Sève’s own operating role, not just a vendor logo. |
| Database / storage | Private networking, least-privilege credentials, TLS, storage encryption and key custody; no public DB/admin consoles. Document separate application, migration and audit-retention privileges. |
| Administration | Named restricted access, MFA, timely revocation, access review, managed support access and incident logs. Clarify Sève versus host responsibilities in contracts. |
| Backups / recovery | Approved encrypted location, protected key and restore access, geographic/transfer review, recovery objectives and tested restoration; see backup-recovery.md. |
| Subprocessors | AI, email, support, telemetry and hosting chain; written purposes/data categories, actual processing and support locations, contracts, transfers and retention; unknown until reviewed. |
| Geographic / legal exposure | Assess data residence and remote access independently; identify third-country legal exposure, contractual transparency and lawful transfer safeguards. |
| Operations | HTTPS termination/proxy trust, secrets vault/rotation, no debug/hot files/fixtures/development routes, bounded logging/access-log redaction, patching, incident runbooks, uptime and restore tests. |

No provider selection or contract approval is completed here. Confirm HDS applicability for every relevant data flow, including AI, rather than assuming an infrastructure certificate covers all external processing.
