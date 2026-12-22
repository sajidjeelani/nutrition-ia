# Phase 1F.2 — Ciqual in stored nutrition plans

The starting point was the active, checksum-verified ANSES Ciqual 2025 release in WAMP with 3,484 foods, 74 constituents, 257,816 composition rows, 1,978 sources and no broken references. Phase 1F.1 established a baseline of 346 PHP tests and 102 frontend tests. The official reference tables and source files were unchanged throughout this milestone.

## Ingredient matching and draft composition

Stored plans have practice- and patient-scoped days, meals and ingredients. They keep stable public IDs, enforce optimistic versions and approve only reviewed meals with goals. Migration 000013 adds a portion description, a restrictive foreign key to a versioned Ciqual food, decimal grams, a match status and a match method on each existing ingredient. It preserves the original name, numeric amount and unit, and does not backfill matches. Older draft clients that omit match data preserve links already saved against those ingredient IDs.

The practitioner searches the active release and explicitly selects a food. The editor shows the localized Ciqual name, group, food code and release. Search reuses the ranked catalog and is limited to 25 results. Editing the ingredient name preserves its reference. Choosing a different reference clears the grams and requires another explicit entry. Removing the reference preserves the ingredient name, legacy amount, unit and portion description. Search runs locally without AI or patient text.

Canonical weight is between 0.001 and 9,999.999 g, with up to three fractional digits. This is an operational input limit. The UI accepts comma and point input. Portion descriptions and legacy amounts stay independent of grams. The states are unmatched, selected with weight required, and matched. The server assigns manual-search provenance. An existing draft can keep an inactive-release link. New and changed links must select an active Ciqual food.

Data edits trigger a debounced, read-only composition request. The usual optimistic, CSRF-protected save persists the draft. The server uses the existing deterministic calculator and aggregates exact decimal strings from meals into days and the plan. It loads foods, constituent definitions and values once per release. Different releases have separate subtotals. Each subtotal uses the full ingredient count of its meal, day or plan for coverage. Unmatched ingredients, missing weights, trace values, upper bounds and missing values contribute no implicit zero. A quantified zero remains quantified. A nutrient with no quantified contributions is unavailable.

## Approval and historical display

Approval retains meal review and explicit confirmation. An incomplete composition warning appears in the dialog when applicable. Practitioners can approve with incomplete ingredients. The same coverage result can inform a future opt-in policy requiring complete composition.

Approval row-locks the plan, checks its version, status and patient status, then commits the status, snapshot, reference links and required audit event in one transaction. Every new approval captures a snapshot, including one recording unavailable composition. Composite foreign keys enforce the plan, practice and patient scope. The unique plan/version key prevents conflicting snapshots. Schema version 1 records the approver, time and ciqual-calculator-v1 engine identifier. The payload preserves the following information.

- Release ID, name, version, checksum, reference basis and attribution.
- Day, meal and ingredient identities, approval-time description, Ciqual food ID and code, explicit grams and match provenance.
- Constituent identity, localized label, units, exact known subtotal, quantified count and completeness for each release and scope.

The integrity hash is SHA-256 of JSON containing the snapshot metadata and payload. The canonicalizer sorts object keys recursively, preserves list order, serializes timestamps as UTC ISO 8601 and preserves decimal strings. The hash detects accidental corruption. It has no legal-signature function. The snapshot model rejects updates and deletes. Restrictive links retain historical foods and datasets even if a future draft workflow removes an ingredient. The read-only nutrition:snapshots-check command reports scope, hash and reference errors without dumping clinical data.

The existing stored plan workflow has no reopen action. Approved plans stay locked. A future revision workflow can create a separate snapshot when approving a new plan version. Activating a new Ciqual release preserves the approved values. Existing approved plans without snapshots stay readable and show a neutral unavailable message. They are never backfilled.

Practitioners see key nutrients, detailed composition, and day and meal summaries. The authenticated portal reads the approved snapshot for the patient's own plan and displays energy, protein, carbohydrate, fat and fibre, coverage and ANSES attribution. It uses a restricted projection without live reference queries. Existing clinical plan views and check-ins retain their previous scope.

Ingredient match set and removal, quantity changes and snapshot creation are audited using scoped resource identifiers. Nutrient arrays and search text are excluded from audit metadata. Existing plan-view auditing covers snapshot views.

## Local verification

Migration 000013 was applied to WAMP with the standard migration command. The 35 existing data-table counts and checksums matched before and after the migration. The comparison uses the original ingredient columns because the migration adds columns there. There are now 13 applied migrations. The six Ciqual reference tables retained their counts and checksums. The active-release integrity check still reports zero broken references.

A fictional WAMP draft was added through the normal plan service and independently reloaded. It retained its official food ID, release and exact decimal weight. It remains a draft awaiting review. The only planned additions were the fictional plan, its children and the match audit event. During the same interval the running application recorded one separate login and a corresponding change to the user-table checksum. The other tables matched. The WAMP snapshot check returned zero errors.

Representative WAMP timings were 19.14 ms for official food-code search (one query), 86.96 ms for saving a one-ingredient draft and its audit event (38 queries across the plan save), and 20.46 ms for the combined meal/day/plan projection (five queries with one release and the plan loaded).

Chrome verified the full match, edit, unmatch, save, approval warning and patient display workflow with fictional accounts and a read-only copy of official reference rows for three foods in disposable SQLite. Draft, approved practitioner and patient views passed in French and English at 1440, 768 and 390 px. All 18 responsive checks had no horizontal page overflow. The browser recorded no JavaScript exceptions, HTTP failures or external requests. The isolated approval service took 41.48 ms and 28 queries, and the snapshot checker passed on the two browser-created snapshots. WAMP verification was limited to draft persistence and calculation.

The full PHPUnit run passed 349 tests and 5,405 assertions. A follow-up run of the expanded nutrition persistence suite passed 12 tests and 174 assertions, including additional successor-release and legacy-approval checks. All 102 frontend tests passed. Vite build, Blade compilation, Laravel optimization, local security and release checks, migration status and both integrity commands passed. Development caches were cleared.

## Future boundaries

Phase 1F.3 can propose candidate references from ingredient text, validate them locally and ask the practitioner to select food and grams. Suggestions cannot write plan references directly or supply nutrient values. A future custom food source needs its own versioned identity and provenance. Targets, therapeutic advice and serving inference remain separate clinical product decisions.
