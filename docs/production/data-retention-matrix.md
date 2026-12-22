# Retention and patient-rights design

12 November 2026. **PROPOSED / REQUIRES LEGAL REVIEW.** Practices' controller role and Sève processor/own-controller roles must be confirmed. No blanket clinical retention duration or legal basis is invented. All clinical periods remain null in config/retention.php; no destructive clinical deletion is implemented or scheduled.

Owner notation: **P** = practice controller (provisional), **S** = Sève operations/security, **L** = legal/DPO review. Retention triggers and final Article 6/9 bases must be recorded per purpose and contract.

| Category / purpose | Owner | Proposed retention / legal status | Future removal method; backup implications |
|---|---|---|---|
| Privacy requests / identity-review, decision and completion evidence | P + L | UNSET / LEGAL REVIEW REQUIRED in config/retention.php | No evidence pruning; separate holds/authority/response policy. No clinical content automatically copied; notes minimized/encrypted |
| Private reviewed JSON export artifacts | P + S + L | Technical expiry 1–24 hours, not a statutory record-retention period | Private encrypted UUID files; immediate download denial on expiry/revocation; manual privacy:prune-exports with dry-run, no schedule; infrastructure backup lifecycle remains separate |
| Patient identity/contact / care coordination | P + L | UNSET; clinical/legal purpose review required | Reviewed purge/anonymization with relationship map and identity separation; backup expiry/restore suppression |
| Consultations / reviewed care record | P + L | UNSET; professional obligations and holds assessed | Restrict/archive then authorized purge if permitted; dependent records and copies included |
| Reviewed documentation / structured note sections | P + L | UNSET / LEGAL REVIEW REQUIRED; version/amendment evidence assessed separately from transcript | Preserve required amendment history; source/derived records included in scoped purge and restore suppression |
| Transcripts / documentation evidence | P + L | UNSET; justify separately from reviewed note, minimize | Specific transcript purge after review/hold decision; no automatic equivalence to clinical note lifetime |
| Plans/days/meals/ingredients/goals / agreed care | P + L | UNSET; approved/version history requirements reviewed | Atomic scoped lifecycle preserving necessary history; backup replay suppression |
| Nutrition goals / agreed follow-up objectives | P + L | UNSET / LEGAL REVIEW REQUIRED; plan relationship and review history assessed | Scope goals and linked goal check-ins together; prevent unrelated plan deletion and reapply restrictions after restore |
| Meal/goal/daily check-ins / follow-up | P + L | UNSET; establish necessity and trigger | Scoped child-row removal/anonymization after assessment; restrict patient and clinician projections together |
| Clinical documents/letters / communication | P + L | UNSET; draft/approved/final may differ | Source and recipient-copy inventory; printed/downloaded copies outside automatic recall |
| Health-literacy annotations / comprehension | P + L | UNSET; tie to source version and clinical need | Remove stale ranges/source derivatives together; no orphaned explanations after source deletion |
| Recording consent / authorization evidence | P + L | UNSET; evidentiary purpose distinct from recording data | Minimized evidence retained for reviewed period/holds, not blanket GDPR consent |
| Audit events / accountability | S + L (role review) | 180-day **development** default; production period unapproved | Existing manual dry-run prune only; legal hold approval and restricted recovery copies required before running |
| Security/operational logs / detection | S + L | 14-day development proposal; production review required | Configure bounded rotation and processor deletion; no clinical payloads; expire log backups too |
| Invitation hashes / activation security | S + L | Existing 30-day post-expiry/revocation/acceptance minimization policy; production review | Manual hash minimization command, never live-token removal; metadata has separate purpose review |
| Sessions / access continuity | S + L | Existing 120-minute idle lifetime, proposed for approval; not guaranteed physical deletion time | Server-driver expiry/GC and sign-out revocation; avoid restoring active sessions from backups |
| Temporary audio / transcription input | P/S + L | Request lifetime only; no persistent audio feature | Existing finally/stream cleanup + hardened OS temp lifecycle; exclude temp from backup, no promise after hard crash until swept |
| Future uploaded photos/PDFs/templates | P + L | UNSET / feature disabled | Ownership/version/hold policy before enablement; remove objects, thumbnails, quarantine and metadata consistently |
| Database/objects recovery copies | S + P/L | Proposed 30-day window pending provider and legal acceptance | Encrypted bounded expiry; restore ledger reapplies deletion/restriction; hold exceptions documented |

Every row requires legal review before a production policy becomes approved. Policy owner must record purpose, basis, retention trigger, deadline, review date and exceptional holds. Update config and operating procedures only after approval; existing manual pruning commands do not authorize running them.

## Deletion lifecycle — future workflow

Phase 1E.6 implements [patient-rights intake and review](../privacy-operations.md). Approved voluntary portal closure sets a distinct closed state, invalidates patient access and preserves the User/Patient and clinical history. It does not remove staff memberships or delete care records. Owner/admin review establishes identity, scope and decision; exports are a selected patient-facing subset, not automatic full disclosure. Clinical erasure, automatic processing restrictions and reopening remain unimplemented pending separate policy approval.

Model lifecycle: active → restricted/archive → eligible after retention/hold assessment → reviewed approval → scoped deletion/anonymization execution → verification/evidence → backup expiry. Archive/soft state alone is not erasure. A hold must have owner, reason category, scope, review/expiry and release authority; preserve only necessary information. Execution must include linked transcripts/plans/check-ins/documents/literacy/future files, search/cache/exports and subprocessors, while minimizing retained audit evidence. No hard-delete route/job added now.

Recovery copies may retain bounded protected data until agreed expiry; no ordinary processing of deleted records from backups. Maintain a restricted deletion/restriction ledger outside the affected restore point, keyed with minimized stable references. Before restoring service, reapply approved removals/holds and revoke restored sessions/tokens. Document inability to individually edit a backup and disclose actual handling rather than claiming immediate universal deletion.

Rights workflow candidates: access with patient-safe versus practitioner-only separation; rectification with necessary clinical amendment history; restriction with operational enforcement; portability/export where applicable with structured secure delivery; erasure assessment with reasoned human response. DPO/legal decides scope and deadlines under applicable law. Track controller instructions, minimal evidence, approved recipients and safe delivery/expiry; never send chart contents as an email attachment. No automated rights administration was built in this phase.
