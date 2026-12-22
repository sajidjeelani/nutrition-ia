# Phase 1F.1 — Ciqual nutrition foundation

This report records the implementation baseline from 21 November 2026. The official dataset was subsequently retrieved, verified, imported and activated on 22 November. See the [Ciqual import and verification evidence](ciqual.md#import-and-activation-on-22-november-2026).

On 21 November, the foundation was exercised using an isolated synthetic bundle while the original download endpoints were unavailable. No fixture data was imported into WAMP.

| Source and import | Evidence |
| --- | --- |
| Official release | ANSES identifies Ciqual 2025 as its latest release. The official counts are **3,484 foods and 74 constituents**. These are validated to the release manifest when importing. |
| Licence and attribution | The official deposit identifies Etalab Open Licence 2.0. The required attribution is **Anses. 2025. Ciqual French food composition table.** No ANSES branding or endorsement is presented. See [source and reuse notes](ciqual.md). |
| Format and provenance | The operator provides the five original XML files from the [official release deposit](https://doi.org/10.57745/RDMHWY). The 2025 publication date, official source URL and published per-file MD5 values are pinned in the [release manifest](../../config/ciqual.php). A validated import records timestamp, per-file SHA-256 and aggregate SHA-256. Those local hashes remain pending for the official release. |
| Database | Six global reference tables store releases, hierarchical groups, foods, constituents, source citations and source values. Same-dataset foreign keys protect relationships. Source identities are unique per version, and a unique nullable activation slot permits one active Ciqual release. |
| Commands | `nutrition:ciqual-import <directory> --dry-run` validates official manifest, counts, values and references without DB writes. Import batches writes in one transaction. Reimporting identical bytes is a no-op, while an imported version with conflicting bytes fails. Import is inactive unless explicitly activated. `nutrition:ciqual-check` reads stored counts, integrity and checksum status. |
| WAMP | Additive migration **000012** applied to `nutrition_saas`, for **12 applied migrations**. The first attempt exposed WAMP's default engine index-size limit. Only the three verified empty, unrecorded tables created by that failure were removed and recreated by the corrected migration. All six reference tables are InnoDB and empty. The pre/post check matched all **308 pre-existing rows across 29 non-migration tables** by checksum. |
| Integrity result | PASS with the isolated fixture. On WAMP the command reports **no active Ciqual dataset** and exits nonzero until an approved official import is activated. The result is expected while the download is unavailable. |

## Calculator and UI

The importer stores source values exactly in billionths of the official nutrient unit, including the original text, available source references, observed min/max text and confidence codes. Measured zero, absence, traces and upper bounds are distinct. The calculator weights each quantified source value by edible grams over the documented 100 g basis and sums exact decimal strings. It returns a version and checksum, an exact known subtotal or null, per-nutrient coverage and explicit completeness. Official kcal and kJ values stay separate, as do salt and sodium. No macros are used to recalculate energy.

The practitioner workspace links to `/{locale}/nutritionist/nutrition-tools`. French is the preferred search ranking, with accent and case normalization, prefix/token matches, code lookup and the available English source name. The food detail uses the official names and group, attribution, availability and expandable composition tables. The calculator supports multi-food search, gram entry, editing, removal and recalculation using CSRF-protected Blade forms. All calculations are local. No clinical content, patient ID, AI request, new JS framework or custom-food write path is introduced.

The isolated query-count checks measured **one catalog search query**, **one composition query** and **four calculator service queries** regardless of ingredient count. Resolving the active release adds one query. The detail route adds one release lookup and one food/group lookup. The calculation page can additionally fetch selected labels and refresh search. The [import evidence](ciqual.md#import-and-activation-on-22-november-2026) records the subsequent measurements with the full catalog.

## Verification

Browser QA used a separately seeded SQLite fixture on loopback, labelled **TEST FIXTURE — NOT CIQUAL DATA**. Normal fictional practitioner sign-in, navigation, case/accent search, food detail, expandable micronutrients, two ingredient calculations, gram edits, removal and recalculation passed. The browser showed partial sodium with a quantified zero, unavailable salt, partial vitamin K and independent kcal/kJ totals. English and French calculator and food detail each passed at **1440 / 768 / 390 px**. The document scroll width equalled its client width in all 12 cases, with any table scrolling contained at mobile width. The browser reported zero console errors. The temporary server and database were removed after QA.

The final PHP suite passed **345 tests / 5,318 assertions**. The **14 Ciqual tests / 209 assertions** cover successful import, dry-run isolation, canonical and conflicting checksums, duplicates, malformed and invalid records, rollback, safe reimport, version pinning, search and the staff UI. The initial regression exposed an uncaught malformed-XML error. The parser now handles it as a bounded validation failure and the final full suite passed.

The Vite build, Blade cache, Laravel optimization, local security and release checks, and **102 frontend tests** passed. All 44 English and French translation keys match. Development config, route, event and view caches were cleared after verification. PHPUnit remains forced to isolated SQLite `:memory:` with an empty DB_URL. The old Xdebug startup diagnostic is unrelated to the milestone.

## Follow-up

Phase 1F.2 can attach versioned CIQUAL food IDs and gram quantities to practice-scoped ingredient revisions and store immutable approval snapshots. It should define the review rules for source matching, incomplete values, portions and patient-facing display before linking them to approved plans. Current plans and the existing AI draft composition placeholder are unchanged. Product/clinical review remains for targets, interpretation, customised foods and patient display. Legal or product review of attribution in commercial deployment and existing production hosting, provider and privacy approvals remain separate. Phase 1F.2 was not started.
