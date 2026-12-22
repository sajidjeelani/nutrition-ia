# AIPD / DPIA technical inputs

Not a completed DPIA or legal risk acceptance. Requires legal/DPO review before real patient processing. CNIL describes the AIPD as a risk-oriented assessment; the later work must assess the processing, necessity/proportionality and risks to people, rather than simply accepting this technical checklist. [CNIL AIPD guidance](https://www.cnil.fr/fr/RGPD-analyse-impact-protection-des-donnees-aipd).

| Input | Current technical facts / decisions still required |
|---|---|
| System / purposes | Laravel/Blade/MySQL SaaS for professional nutrition care; staff and patient portals; optional practitioner-initiated AI drafts. Scope excludes billing/analytics/production deployment. |
| Data subjects | Patients, practitioners, practice members, invitation recipients; determine minors/vulnerable-person scope before deployment. |
| Categories | Identity/contact, health history/transcripts/documentation, plans/goals/check-ins, documents/explanations, credentials/hashes, invitations, minimized security references. |
| Data flows / recipients | See ai-data-flow.md and subprocessor-register.md. Only explicit provider operations send selected data; no real provider request needed for this milestone’s QA. |
| Necessity / proportionality | Practices must justify each collected field, audio use, AI use, identifiers in context, monitoring and retention. Consider a manual non-AI alternative and removing optional identity from prompts. |
| Retention | config/retention.php; clinical durations intentionally unresolved. Temporary audio only. Manual audit/hash pruning; no automatic clinical deletion. |
| Access / security | Active identity/practice/patient resolvers; role gates and policies; composite ownership FKs; CSRF; security headers; scoped audits; consent state. See threat-model.md. |
| Hosting assumptions | Local WAMP is development only. No verified storage/backup encryption, certified production hosting or approved provider transfer arrangements. See france-hds-deployment.md. |
| Risks / impacts | Disclosure, discrimination, loss of confidentiality/control, incorrect AI statements, unavailable records, coercive recording or excessive retention. Clinician review does not eliminate these risks. |
| Unresolved organizational safeguards | Notices, bases under Articles 6/9, instructions/DPA, rights workflow, incident response, access reviews, privileged access, transfers, training, provider review, residual-risk acceptance. |
| Patient-rights operations (Phase 1E.6) | [Technical intake/review, separate portal closure and scoped private export](privacy-operations.md) implemented. Evidence retention, legal applicability/deadlines, full clinical disclosure, contacts, restriction/erasure execution, reopening and response delivery remain organizational/legal decisions. No impersonation or identity-document storage. |

Record processing scale, countries, support access, vulnerable groups, professional obligations, consultation requirements and risk owners before the DPO/counsel completes the assessment. Do not treat application tests as legal approval.
