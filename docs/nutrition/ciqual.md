# Ciqual reference data

ANSES lists [Ciqual 2025](https://ciqual.anses.fr/cms/en/2025-anses-ciqual-table) as the latest release as checked on 21 November 2026. The [official download deposit](https://doi.org/10.57745/RDMHWY) lists 3,484 foods and 74 constituents, published on 19 November 2025 under the Etalab Open Licence 2.0. Cite **Anses. 2025. Ciqual French food composition table.** Preserve source meaning and version, and avoid implied endorsement or ANSES branding. See [reuse terms](https://ciqual.anses.fr/cms/en/node/22) and the [2025 format documentation](https://ciqual.anses.fr/cms/sites/default/files/inline-files/Table%20Ciqual%202025%20doc%20ENG_2025_11_19.pdf).

## Parsing contract

Use the official extracted XML bundle, supplied by the operator in an ignored private directory such as `storage/app/private/ciqual/2025`. Keep the five original filenames (`alim`, `alim_grp`, `const`, `compo`, `sources`, each ending `_2025_11_03.xml`). Prefer XML because it retains the constituent identities, confidence labels and source codes. Validate against the deposit's published checksums and record a SHA-256 hash for each file and for the ordered bundle manifest. Keep separate rows for distinct food codes. Preserve official FR/EN labels, optional scientific name, Jones factor, INFOODS identifiers and the group path through up to three levels.

Units are taken from the parenthesized unit annotations in the official constituent labels, distinct from the component name itself. Section 3.2.1 defines the basis as 100 g of edible food. Preserve the official energy entries and keep salt and sodium separate. No unit conversions or energy derivations occur during import.

Store reported numbers as integers in billionths of the constituent's official unit. Accept a decimal dot or comma, reject unsupported strings or values outside storage precision instead of rounding. A literal zero remains quantified. A dash or empty field is missing; an absent food/constituent pair also counts as missing. A trace has no exact value; a less-than result stores the threshold separately from its nullable amount. Keep the original value text, source codes, original min/max text and confidence codes. A source confidence code describes ANSES's data, not the certainty of a Sève calculation.

## Operations and calculation

```sh
php artisan nutrition:ciqual-import storage/app/private/ciqual/2025 --dry-run
php artisan nutrition:ciqual-import storage/app/private/ciqual/2025
php artisan nutrition:ciqual-check
php artisan nutrition:ciqual-import storage/app/private/ciqual/2025 --activate
```

Download XML explicitly before import. The [ANSES deposit on Zenodo](https://doi.org/10.5281/zenodo.17550133) is an alternate download for the five 2025 XMLs. The same release checksums apply. Runtime has no upstream dependency. A dry run checks local bytes, structure, counts and referential integrity without writes. Import keeps the full release atomic and batches value inserts; identical files are a no-op. Conflicting bytes for an imported version fail. Review the next official version's documented schema, counts, units, and checksums before adding it to the supported release manifest. Import it inactive, verify it, then explicitly activate it. Activation changes the current version pointer, leaving historical rows readable.

The importer needs PHP XMLReader and SimpleXML. The calculator needs BCMath and 64-bit PHP. Both are available in the local WAMP PHP runtime. The current reference bases are defined in the version manifest. An additional basis requires review of the arithmetic and source documentation before it is supported.

The integrity command reports counts, broken references and stored manifest checksum for each release. It exits nonzero if there is no active release, including after a first validated import that is still inactive. Review the printed checks, activate explicitly, then run the command again.

For each quantified ingredient value, multiply the per-basis amount by grams and divide by the reference grams. Sum exact decimal strings with BCMath, using bounded input to avoid truncation. No rounding in the engine. Portion values are grams with up to three decimal places. Qualified and missing values contribute no numeric value. Report the sum of quantified contributions separately as a known subtotal, the number of quantified inputs, and complete/partial/unavailable status. A total with no quantified inputs has no numeric result. The UI labels the data as average composition and exposes the source version.

## Future clinical linkage

Existing ingredient rows remain unchanged. Phase 1F.2 can link a practice-scoped ingredient revision to an immutable reference food row and a decimal gram quantity, alongside the existing free-text name and amount/unit. An approved-plan snapshot should pin dataset ID/version/checksum, exact food codes and weights, engine version, source units/basis, totals and coverage. Approving or re-approving should create a new snapshot instead of recalculating an existing one. A future custom food model needs separate provenance and must never update reference rows. AI can suggest matches for practitioner review; only the selected structured food and grams feed the calculator. Dietary targets, diagnosis, and clinical interpretation are outside this engine.

See the [Phase 1F.1 verification report](phase-1f1-report.md) for the status of the official download and import.

## Official import retry — 21 November 2026

**Official data import still blocked by source availability.** Published metadata for DOI `10.57745/RDMHWY` identifies release 1.0, published 19 November 2025, with 3,484 foods and 74 constituents. The published MD5 values agree with the release manifest. The live deposit page, metadata API and bulk download timed out. The ANSES release endpoint returned HTTP 503. The private import directory contained no XML files.

| Official filename | Published MD5 | Local verification |
| --- | --- | --- |
| `alim_2025_11_03.xml` | `8e1171d63cee4b6010cfce25dd29243d` | No bytes retrieved |
| `alim_grp_2025_11_03.xml` | `c31aeea90349c3aab86f98ef5f4f10da` | No bytes retrieved |
| `compo_2025_11_03.xml` | `2da725585946434df320d8041631998b` | No bytes retrieved |
| `const_2025_11_03.xml` | `d8f2f25fdacb887bc993a6eeaf80f203` | No bytes retrieved |
| `sources_2025_11_03.xml` | `5469598d6b4811672b65e1644dfc6485` | No bytes retrieved |

Individual and aggregate SHA-256, official dry run, import, activation and real-catalog verification are pending. WAMP was accessed only for read-only checks. All six reference tables are empty, 12 migrations are recorded, and `nutrition:ciqual-check` exits 1 because no release is active. Take the dated application-table snapshot immediately before the eventual import. The implementation baseline remains 345 PHP tests, 5,318 assertions and 102 frontend tests.

## Import and activation on 22 November 2026

The ANSES release files were retrieved from the [ANSES Ciqual 2025 deposit on Zenodo](https://doi.org/10.5281/zenodo.17550133) after the original endpoint timed out. Each downloaded XML matched the MD5 published by [Recherche Data Gouv for DOI 10.57745/RDMHWY](https://doi.org/10.57745/RDMHWY) and listed above. The original XML bytes remain in private, ignored storage.

| File | Verified local SHA-256 |
| --- | --- |
| `alim_2025_11_03.xml` | `e0b1de25b3039028205e9d54a96892e403e1b313c2efeb41180fabe132627478` |
| `alim_grp_2025_11_03.xml` | `e216928be1001aed15ba1b120405b70a98145da2a1a76026d6e33542bd5e39dc` |
| `compo_2025_11_03.xml` | `8c46a9032ece4eab4ffccc9dfcb0c490ec2f416aa664cc1ee013b241c6bdd4af` |
| `const_2025_11_03.xml` | `3a231ea3e9836e4ac0b6ff94511e010210b2523d1b8b486c6b29e211066ba3f3` |
| `sources_2025_11_03.xml` | `73e6a0c573f88c23f23b4670a016c616edea806b3d92340942cdbdb9b4323137` |

Aggregate SHA-256 is `5fcafd0f105360ccefb24b39f57e7f5f24352375dc86447643ccef775283e9a3`. The dry run passed in 20.34 s. WAMP imported the release inactive at `2026-11-22 07:07:16 UTC`, then activated it explicitly after the integrity and preservation checks passed. The post-activation snapshot completed at `2026-11-22 12:09:23 PKT`. The schema records import time and the active release pointer. It has no activation timestamp column. The active check found 3,484 foods, 74 constituents, 257,816 composition rows, 1,978 sources and zero broken references. All 30 non-reference table counts and checksums matched before import, after inactive import and after activation.

The original release exposed three importer cases. Food `24999` has an all-zero path absent from the group file and is displayed as unclassified. The English label for constituent `51104` contains a denominator typo. Sève uses the matching French and release basis of 100 g and corrects the English display label. Source `1` has an explicitly blank citation and retains its source identity and blank citation. The importer preserves the original XML and checksums.

The reference data contains 151,981 quantified values (30,870 exactly zero), 83,246 missing values, 2,514 traces and 20,075 upper bounds. Source and confidence codes are present on 174,570 rows, minimum on 31,357 and maximum on 33,715. Local catalog checks passed for French case, accent, exact, prefix, multi-token and code searches. Food detail includes the source code, group and separate kcal, kJ, salt and sodium entries. The calculation checks passed for single and multiple foods, weight changes, removal and incomplete nutrient coverage.

Representative local MySQL service timings were 22.79 ms for common search (one query), 21.24 ms for prefix search (one query), 7.57 ms for food detail (two queries), 11.78 ms for one ingredient and 12.00 ms for two ingredients (four queries each).

Chrome verified the same checksum-validated release on an isolated local database with a fictional practitioner and the normal sign-in flow. Food details, the expandable composition table, adding and removing foods, gram inputs, calculated totals, incomplete coverage and attribution passed in French and English at 1440, 768 and 390 px. All 12 page checks had no horizontal page overflow. The browser recorded no JavaScript exceptions, failed HTTP responses or off-origin HTTP requests.

The final isolated PHP suite passed 346 tests and 5,329 assertions, including 15 Ciqual tests and 220 assertions. The initial full run reported one HTTP 419 in a clinical-document preview test while cache checks were running. Both the isolated clinical-document class and the full rerun passed. All 102 frontend tests, Vite build, Blade compilation, Laravel optimization, migration status, local security and local release checks passed. Development caches were cleared after verification.
