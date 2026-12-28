# Changelog

All notable changes to `phlix-plugin-example` are documented here.
Historical entries are kept verbatim; corrections fold in as new
entries (estate precedent).

Style law for entries written from 2026-12-23: one behavior-fact per
bullet, prose wrapped at ~72 columns, and a commit cited in one short
form throughout (7 hex digits, e.g. `99906be`). Dated bodies fold
under the single `## Unreleased` heading with dated sub-lines;
nothing existing is ever removed.

## Unreleased

### 2026-12-28 — owner namespace law adjudicated and codified
(phlix-plugin-example::S-example-026)

- The estate's open naming question — flat `Phlix\Plugin<NsSuffix>\`
  root vs the three-segment `Phlix\Plugins\<Category>\<Name>\` root
  some siblings carry — is decided: the flat root is the standard
  for every new plugin, and the deeper roots of anilist, lastfm,
  omdb, trakt and musicbrainz are grandfathered; nothing migrates.
  Owner ruling 2026-12-27, recorded `go` in the rulings ledger
  2026-12-28.
- README **Fork as a starter** now opens with the law: the flat
  root, a `Phlix\Plugin<NsSuffix>\Tests\` dev map, a role-named
  entry class (`TmdbMetadataProvider`, not `TmdbPlugin`), the
  grandfathering, the 2026-12-28 estate census (15 of 20 published
  plugin roots already two-segment), and the fact that nothing
  enforces a root host-side — `PluginLoader::enable()`
  instantiates whatever FQCN `plugin.json` `entry` names once
  `class_exists()` resolves it.
- The `fork-as-starter` skill carries the same rule as its first
  Critical bullet, in both trees (`.claude/` and the `.opencode/`
  twin, per the parity law), so the skills, the README and the
  teaching surfaces state exactly one naming law.
- No code, manifest or `composer.json` moved: re-rooting was not
  the chosen branch of the ruling, so no migration step is owed
  before the next release cut.

### 2026-12-27 — audit-gate composer-envelope cure and gate logs
re-saved at the cure round's own tree
(phlix-plugin-example::S-example-023, review findings R2-C1 / R2-F1 / R2-F2)

- R2-F2: the security-audit gate reddened a CLEAN audit under composer
  2.9+/2.10. Its reachability guard demanded the payload carry an
  `unreachable-repositories` key, but composer emits that key only when
  the list is NON-EMPTY (verified against the upstream `Auditor`
  source in every version that has it, 2.9.0 through 2.10.x, and
  reproduced live on composer 2.10.1 on this box: a clean
  `composer audit --locked --format=json` prints `advisories`,
  `abandoned` and `filter`, and no reachability key). The CI
  `composer-audit` job — the never-neuterable final job — therefore
  failed on every push. Cure: absence of the key reads as the empty
  list only when the payload still proves itself a composer audit via
  the `abandoned` key, which `Auditor` emits unconditionally from
  2.7.0 (also verified against upstream 2.7.0 through 2.10.x); a
  payload with NEITHER key still exits 1, so cannot-measure still
  fails loud. Both keys are now declared constants
  (`UNREACHABLE_REPOS_FIELD`, `ABANDONED_FIELD`) that the guard body
  reads, pinned by a new test in the shape of the `IGNORE_REASON_FIELD`
  law, and composer 2.10's real clean shape is convicted green by a new
  fixture test.
- `MIN_COMPOSER_VERSION` 2.4.0 → 2.7.0: the floor now matches the
  oldest composer whose JSON payload the gate can actually read as
  self-identifying. 2.4 through 2.6 emitted only `advisories`, so at
  those versions the gate could not distinguish a clean audit from a
  non-audit payload — exactly the assumption its doctrine forbids.
- R2-C1 / R2-F1: the wave and the two cure commits (`9cab623`,
  `add221f`) claimed green totals that no saved log covered — every
  gate log under `/tmp/px-85-phlix-plugin-example/` predated the cure
  commits. The full battery has been re-run once per PHP leg on this
  round's tree and saved there with `-cure` names: phpunit, phpstan
  level 9, phpcs, the live security-audit gate, `composer validate`
  and a `composer update --dry-run` on 8.3.38 and 8.5.14.
- Re-derived after this cure: `SecurityAuditCheckTest` 39 methods /
  39 cases (the reachability family moved 1 → 3 tests), suite total
  103 cases / 561 assertions; `AGENTS.md` and `CLAUDE.md` restate it.
  The wave entry's 548 and the prior cure round's 551/552 claims stay
  in this file verbatim as the historical record; the `-cure` logs
  are the evidence for the tree they were run on.

### 2026-12-27 — PHP 8.5 compatibility wave: matrix widened,
lock rolled, both legs green (owner directive 2026-12-27)

- `composer.json` needed no platform cure: `require.php` was
  already `>=8.3`, there is no `config.platform.php` pin, and
  `phpunit/phpunit` was already `^12.5` — so the ceiling story
  was honest before this wave touched the repo.
- `composer.lock` rolled six dev-half packages to their newest
  8.3-compatible patches: `phpstan/phpstan` 2.4.0 → 2.4.1,
  `phpunit/phpunit` 12.5.50 → 12.5.51, `phpunit/php-code-coverage`
  12.5.10 → 12.5.11, `sebastian/diff` 7.0.1 → 7.0.2,
  `sebastian/global-state` 8.0.3 → 8.0.5, and
  `staabm/side-effects-detector` 1.0.5 → 1.0.6. Package count
  unmoved (31 = 5 require + 26 require-dev), so the corpus
  censuses stay true.
- The same lock resolves unchanged under PHP 8.5.14
  (`php8.5 composer update --dry-run`: nothing to modify), and
  the full suite plus PHPStan and PHPCS pass on both 8.3.38 and
  8.5.14 — 101 tests, 548 assertions, zero deprecations on
  either leg.
- `.github/workflows/test.yml`: the `phpunit` job matrix grows
  from `['8.3', '8.4']` to `['8.3', '8.4', '8.5']`; the
  coverage-upload leg stays pinned to 8.3. The README
  **Requirements** bullet and the matrix comment follow the
  widened list.

### 2026-12-27 — roll-discipline teeth widened to the lock diff;
three uncited lock moves cited (PHP 8.5 wave cure)

- The cure landed as `9cab623`, which adopted a `chore(deps):`
  subject for this discipline family — the ritual's citation arm
  therefore names it here.
- The wave commit `9d78908` above moved six packages in
  `composer.lock` under a `fix:` subject. The roll-discipline guard
  `testEveryRollCommitSinceTheRitualIsCitedInTheChangelog()`
  classified roll commits by subject regex
  (`^(chore\(deps\)|updated libs)`), so the lock move was never
  looked at and the wave entry above carried no short-sha citation
  for it — the same structural hole that let the silent 2026-12-16
  roll (`837e350`) land uncited, closed by S-example-023 only on
  its symptom.
- Cure: the guard now classifies by what a commit does, with two
  arms — any commit whose diff touches `composer.lock` (whatever
  subject it carries) plus the old subject class, kept so a
  roll-class commit that moves no lock stays in reach. The
  `chore(deps):` subject law of the 2026-11-19 forward-policy
  bullet still stands for new rolls; the path arm gives the guard
  teeth where a subject misses the law. A deliberate subject move
  is now caught by the diff, not by wording.
- This entry cites the other two lock-touching commits in the
  ritual window that the widened arm convicts, both
  content-hash-only moves with no package resolution change (the
  package set is byte-identical in each): `2b40855` refreshed the
  hash for the `psr/log` `require` added by the S-example-009
  diagnostics move, and `c5493d0` refreshed it for the
  `psr/container` constraint widening of S-example-025 (no
  resolution change — `detain/phlix-shared` pins `^2.0`, so the
  lock still resolves 2.x).
- Roll currency propagated to the agent-doc surfaces: `AGENTS.md`
  and `CLAUDE.md` restated `HelloMetadataProviderTest.php` at 31
  methods / 45 cases and a 95-case suite, stale since `2b40855`
  grew the file; both now restate the measured truth (the
  roll-ritual law requires re-deriving counts at every roll, and
  the wave re-measured without propagating). Re-derived after this
  cure: `HelloMetadataProviderTest` 37 methods / 51 cases (three
  provider-riding methods; the `unusableGreetingSettings` provider
  has 8 rows, not 9, and `absentGreetingSettings` 1),
  `SecurityAuditCheckTest` 37 methods / 37 cases, suite total 101
  cases / 552 assertions — the widened guard now convicts seven
  roll-class commits (three by subject, three by lock diff, plus
  this cure's own `9cab623` by the subject law it enforces), so
  the assertion count moves from the wave's 548.

### 2026-12-23 — CHANGELOG roll currency: the silent 2026-12-16
roll recorded, corpus censuses rotated, roll discipline given
teeth (phlix-plugin-example::S-example-023)

- This entry records the 2026-12-16 dependency roll, which landed
  without one and broke the roll ritual this file declared on
  2026-12-02 (the forward-policy bullet of the 2026-11-19 entry):
  every lock move gets a named entry.
- `837e350` ("updated libs", 2026-12-16) touched `composer.lock`
  only: `nikic/php-parser` v5.9.0 → v5.10.0, `phpstan/phpstan`
  2.3.7 → 2.4.0, `phpunit/php-code-coverage` 12.5.8 → 12.5.10,
  `phpunit/phpunit` 12.5.45 → 12.5.50, `sebastian/comparator`
  7.1.8 → 7.1.9, `sebastian/complexity` 5.0.0 → 5.0.1, and
  `myclabs/deep-copy` 1.14.0 dropped from the dev half. The lock
  goes 32 → 31 packages (5 require + 26 require-dev). This
  subject is the bare "updated libs" form the 2026-11-19 entry
  retired; it predates the enforcement added below.
- `35fefe1` ("chore(deps): update detain/phlix-shared to
  ^0.60.0; normalize setup-php pin to 4424c9aa", 2026-12-16)
  advanced `detain/phlix-shared` v0.59.0 → v0.60.0 with the
  `composer.json` constraint `^0.59.0` → `^0.60.0`, and re-pinned
  both `shivammathur/setup-php` uses in
  `.github/workflows/test.yml` from `eb7c497e` to the estate
  canonical `4424c9aa`. Package count unmoved.
- `scripts/security-audit-check.php` and
  `tests/SecurityAuditCheckTest.php`: the two "Measured …
  committed lock" docblock censuses that carried "32 packages
  (5 require + 27 require-dev), dated 2026-12-02" rotate to the
  live lock — 31 (5 + 26), dated 2026-12-23. The floors
  `MIN_AUDITED_PACKAGES` 28 / `MIN_AUDITED_DEV_PACKAGES` 24 are
  unchanged: they sit below the live count by design.
- `tests/SecurityAuditCheckTest.php`: two new guards close the
  mechanism, not just this instance.
  `testTheMeasuredCorpusRestatementsMatchTheCommittedLock()`
  pins every census figure in both files against the committed
  lock as it stands today (and counts the census sites, so a
  restatement reworded out of recognition reddens the suite);
  `testEveryRollCommitSinceTheRitualIsCitedInTheChangelog()`
  fails when any `chore(deps):`-class commit after the ritual's
  2026-12-02 date lacks its short sha in this file — a
  full-history scan finds the three-window roll commits and a
  shallow CI clone can only see fewer, never false-fail. Teeth
  proven by mutation: a planned roll commit with no entry
  reddens the second guard; a docblock figure doctored back to
  32 reddens the first.
- `AGENTS.md` and `CLAUDE.md`: both §Known drift items this
  step cures move to the closed line, and the guard-suite
  inventory and suite total re-measure with the two new tests.

### 2026-12-23 — prose micro-fix bundle (phlix-plugin-example::S-example-022)

- README: the loader's "ONLY channel" quote now appears once, under
  **What it does → Settings delivery**; the **Settings & secrets**
  bullet cross-references it instead of restating it, so an upstream
  loader-comment change is a one-line edit in this file.
- README: the in-process demo echoes each call's payload as JSON, so a
  successful run prints four lines instead of staying silent.
  `test_readme_in_process_demo_holds()` mirrors the added `search()`
  echo line for line, as it already did for the rest of the block.
- README: the **Requirements** entry no longer calls `composer.json`
  the only declared source of the PHP floor — the CI matrix declares
  it too, and the reworded sentence names both.
- Docs spelling swept to the American house precedent (labelled →
  labeled, analysed → analyzed, behaviour → behavior, sanitised →
  sanitized, normalise → normalize, pluralise → pluralize): README,
  AGENTS.md, CONTRIBUTING.md,
  `.claude/rules/security-audit.md`,
  `.claude/skills/plugin-manifest/SKILL.md`, and the live
  `Unreleased` blocks of this file. `CLAUDE.md` carried no prose
  spelling to sweep.
- Code identifiers and literal commands keep their upstream spelling
  and are untouched: `SettingsMasker::normaliseTier`,
  `normaliseAdvisoryMap()` in `scripts/security-audit-check.php`, and
  the `phpstan analyse` subcommand named in the guides.
- `composer.json`: the description now reads "A hello-world metadata
  provider", unifying the fixture name's casing with the README's
  "hello-world template" while keeping the estate's capitalized
  sentence-opening form for a package description.
- `AGENTS.md` and `CLAUDE.md`: the stated suite total follows the
  demo-pin addition — 87 cases, 300 assertions (was 299).
- CHANGELOG: the four unwrapped bullets in the live
  `Unreleased — 2026-11-11` block are split one-fact-per-bullet and
  wrapped to the new style law.
- Typographic corrections to shipped text, with no recorded fact
  changed: the two `99906be1` cites in the 2026-10-30 block now read
  `99906be` (the form used everywhere else), and the line break that
  split "first-class" inside the 2026-10-29 install-recipe entry is
  unwrapped.

## Unreleased — 2026-11-11

### Changed

- Dependency upgrade: `phpunit/phpunit` `^10.0` -> `^12.5` (12.5.44).
  PHPUnit 13 needs PHP 8.4+, so 12.5 is the newest line that keeps the
  declared `>=8.3` floor.
- `phpstan/phpstan` 2.3.1 -> 2.3.5, with a full transitive refresh in
  `composer.lock`. The `detain/phlix-shared` pin is untouched.
- `phpunit.xml` was already valid for PHPUnit 12; the one `createMock`
  without expectations became `createStub`.
- CI actions bumped: `actions/checkout` v6.1.0 -> v7.0.1 and
  `shivammathur/setup-php` to the current v2.40.0 (both SHA-pinned).
- Audit clean (32 locked packages).
- Audit gate (MAL-17): `scripts/security-audit-check.php` messages no
  longer print the slash-stem plurals "advisory/ies" /
  "repository/ies"; they pluralize correctly (1 advisory,
  2 advisories).
- The MAL-17 change is an estate family wave; the test mirrors were
  updated in lockstep.

### Added — behavioral tests for the host-driven surface

- `tests/HelloMetadataProviderTest.php`: the suite covered only
  `lookup()`, `subscribedEvents()` and the lifecycle no-ops, yet the
  README claimed it exercised the `configure()` → `getDetails()` demo.
  New tests pin `configure()` (a string `greeting` reaches both
  `search()` and `getDetails()` and overrides the constructor value;
  unrelated keys are ignored; a missing key, an empty string and every
  non-string shape — null, int, float, bool, list, Stringable object —
  keep the default *and* the last good greeting; a whitespace-only string
  passes through verbatim), `search()` (fixture id only, exact match,
  options ignored), `getDetails()` (routes the fixture id through
  `lookup()`, unknown ids and the fixture *path* return `[]`), the
  search-id-feeds-getDetails triad order, and the README "Use" snippet
  line for line. Teeth proven by mutation: dropping the empty-string
  arm, the `is_string` arm, the `greeting` key, the search guard, or
  loosening the getDetails id match each reddens the suite. Provider
  suite 12 → 41 tests; whole suite 45 → 74 tests (169 → 224
  assertions).
- `README.md`: the "Use" paragraph now names the test that pins its
  snippet and states what the absorb rule keeps, so the claim is true.

### Fixed — stale `detain/phlix-shared` pin in the agent guides

- `AGENTS.md` and `CLAUDE.md` stated the dependency as
  `detain/phlix-shared ^0.21.0` while `composer.json` requires
  `^0.54.0`. Both guides now name the package without a version and
  point at `composer.json` as the single source of truth, so the prose
  can no longer drift behind future pin rotations.
- Correction to the 2026-10-30 entry below ("`detain/phlix-shared ^0.6`
  → `^0.21.0` (matching `composer.json`)"): that rotation was accurate
  when written but went stale once `composer.json` moved on; the entry
  is kept verbatim as history and superseded by this one.

### Changed — README fork-as-starter checklist

- `README.md` "Fork as a starter": the intro now counts three test
  files plus a bootstrap (`HelloMetadataProviderTest`,
  `ManifestContractTest`, `SecurityAuditCheckTest`; it said two), and
  the checklist names the duties a fork previously had to discover:
  drop or replace the `composer.json` `repositories` VCS entry for
  `detain/phlix-shared` once it resolves from Packagist; edit the
  `SOURCE_NAME` slug (`'example'`) alongside any class rename; re-measure
  the lock and re-pin both `MIN_AUDITED_PACKAGES` /
  `MIN_AUDITED_DEV_PACKAGES` floors together with the guard test's
  restated copies; and delete or re-parameterize the `@copyright` line
  `scripts/add-headers.php` stamps.

### Fixed — `.claude/` agent context was silently untrackable

- `.gitignore` excluded the `.claude/` directory itself, so git never
  descended into it and the `!.claude/{settings.json,rules/,skills/,hooks/}`
  negations were inert: nothing under `.claude/` was ever committed, and
  `CLAUDE.md`'s Caliber step (`git add ... .claude/ ...`) staged nothing.
  The rule is now `.claude/*` (contents, not the directory), so `rules/`,
  `skills/` and `hooks/` are tracked. `.claude/settings.json` stays
  ignored on purpose: it hardcodes a machine-specific `caliber` path
  (same call as `phlix-server` / `phlix-hub`).
- The now-tracked `.claude` skill and rule copies were corrected before
  their first commit: `metadata-provider-class` is synced to its fixed
  `.opencode/skills/` twin; `fork-as-starter`, `plugin-manifest`,
  `phpunit-test` and the `plugin-lifecycle` / `testing-patterns` rules
  no longer cite the removed `dev-stubs/LifecycleInterface.php`, the
  retired `Phlix\Plugins\Contract` namespace as live drift, or a stale
  `detain/phlix-shared ^0.6` pin, and now teach the three shared
  contracts the host consults, manifest `events` as `EventNameMap`
  aliases (not class-strings), and the fork's audit-floor and
  `@copyright` chores. `CLAUDE.md` lists what `.claude/` tracks.

### Changed — 2026-12 fold batch: audit-gate corpus currency, `tests/` inside both static gates

- docs(audit-gate): re-measure the corpus docblocks against the final
  lock — 32 packages (5 require + 27 require-dev), dated 2026-12-02.
- The guard-test restatement follows in the same shape (S-example-13).
- `tests/` now sits inside both static gates: `phpstan.neon` analyzes
  `tests/` at level 9, and the bare `vendor/bin/phpcs` surface scans
  `tests/` under PSR-12.
- The phpcs surface carries tests-scoped relaxations for the house
  snake_case test naming and for co-located in-file doubles.
- phlix-shared's classified split-ruleset doctrine is folded into one
  surface here because CI runs a single bare phpcs invocation.
- Test fixups: the void lifecycle hooks prove the language-enforced
  void return instead of capturing it to `assertNull`.
- The manifest pins narrow each JSON level and bind
  `subscribedEvents()` through the lifecycle contract rather than an
  untyped dynamic instantiation.

### Fixed — changelog currency: same-day supersession notes and an ID legend

- Correction to the 2026-11-06 entry below ("Fixed — scaffold documentation
  truth and dead-stub removal", `5144e96`): its statement that a
  `plugin.json` override "is persisted but never delivered" was accurate as
  authored (16:24) but was superseded two hours later the same day by the
  "Changed — reference class wired through the real host contracts" entry
  (`1ecc821`, 18:36), which wires the class through
  `Phlix\Shared\Plugin\ConfigurableInterface` so `configure()` does deliver
  the persisted `greeting` — behavior the `configure()` absorb-rule tests
  pin. The entry is kept verbatim as history and superseded by this note,
  the same shape as the 2026-11-11 correction to the 2026-10-30 guide-pin
  entry.
- Strike-context on the closing paragraph of the 2026-10-29 install-recipe
  entry (`99906be`): "the `greeting`/`lookup()` limitations are the
  template's known majors (M1/M2 in the review queue)". M1 (settings
  persisted but never reaching the instance) was resolved by the 2026-11-06
  wiring above — `configure()` is now the live delivery seam. M2 (the host
  never calls `lookup()`) was never a defect: `lookup()` stays the didactic
  fixture helper `getDetails()` delegates to, exactly as the 2026-11-06
  entry documents. Neither limitation is open; the paragraph stands as
  history.
- Legend of the ID forms cited across the dated entries: `W-min36`–`W-min39`
  are the numbered batches of the 2026-10-30 example minors campaign;
  `M-EXAMPLE-NN` is the example review-queue finding-ID space, spanning
  severities (cited both inside the minors batches and as the
  `M-EXAMPLE-07` majors entry heading); `S440EXAMPLEGUARDW3Q5` is the
  estate S440 guard-hardening lane token, carried as `LANE_TOKEN` in
  `tests/SecurityAuditCheckTest.php` with its own pin; "reconciler
  true-miss" names the 2026-10-30 class in which a queue `cured-by:`
  attribution (`99906be`) proved adjacent-only — the guidance was verified
  absent at the tip and content-fixed in that same section rather than
  accepted on the ledger claim.
- Forward heading policy: dated `Unreleased — DATE` bodies fold under one
  `## Unreleased` heading with dated sub-lines; nothing existing is ever
  removed (the verbatim-history law at the head of this file). Four
  `## Unreleased` headings exist at the time of writing.

### Changed — 2026-11-19 dependency roll `b2f8710` (recorded for currency)

- `b2f8710` ("updated libs", 2026-11-19) touched `composer.lock` only:
  `phpunit/phpunit` 12.5.44 → 12.5.45 (`47d052b5` → `ca97be29`) and
  `phpstan/phpstan` 2.3.5 → 2.3.7 (`645a1bd6` → `90c91c24`).
  `composer.json` untouched, lock `content-hash` unchanged, package count
  unchanged — still 32 locked packages (5 require + 27 require-dev), audit
  clean. The 2026-11-11 "Dependency upgrade" entry above carried no line
  for this roll; its certified-against figures `12.5.44` / `2.3.5` are
  superseded — suite and gates stand certified against `12.5.45` / `2.3.7`.
  Re-derived from the committed lock after the 2026-12-02
  `detain/phlix-shared` pin advance (`ee1b90d`, `v0.54.0` → `v0.59.0`): the
  tooling figures and the 32 (5 + 27) count are unmoved by it; the
  companion corpus-docblock restatement is recorded in its own entry.
- Forward policy for roll commits: future dependency rolls adopt a
  `chore(deps):` subject (`ee1b90d` already follows it), retiring the bare
  "updated libs" form of `b2f8710` so each lock move greps to one named
  family.

## Unreleased — 2026-11-06

### Fixed — scaffold documentation truth and dead-stub removal

- `src/HelloMetadataProvider.php`: the developer-guide `@link` now points at
  the `detain/phlix-docs` repository (the old `detain/phlix` path 404s) —
  the same URL the README already used. The class docblock and the
  `$greeting` property comment drop the unstable "Phase A.6 / A.7" roadmap
  lettering and state the shipped behavior instead: settings reach an
  instance only through `Phlix\Shared\Plugin\ConfigurableInterface`, which
  this reference class does not implement, so a `plugin.json` override is
  persisted but never delivered.
- `.opencode/skills/metadata-provider-class/SKILL.md`: the file-header rule
  (Critical list and Step 2) now emits the `@copyright`/`@license` docblock
  above `declare(strict_types=1);`, matching the reference class and
  `scripts/add-headers.php` rather than contradicting both. A new Critical
  warning states that the host never calls `lookup()` and that a real
  provider is registered through `MetadataSourceInterface` with settings via
  `ConfigurableInterface`; the worked TMDB example, the `onEnable()` guidance,
  and the Step 7 note are rewritten around those interfaces, and the
  "byte-for-byte consistent" overclaim is replaced with a plain statement
  that the skill pre-wires the documented container-retention extension point.
- Removed the offline `dev-stubs/LifecycleInterface.php` contract stub and the
  unreachable `interface_exists` fallback in `tests/bootstrap.php`:
  `detain/phlix-shared` is a hard Composer dependency, so the real
  `Phlix\Shared\Plugin\LifecycleInterface` is always on the classpath and the
  fallback branch could never fire (proven: `interface_exists` is true
  immediately after the unconditional autoloader require). Skill, `AGENTS.md`,
  and `CLAUDE.md` prose that pointed at the stub now reference the shared
  contract, and the unsatisfiable "keep the stub byte-compatible" instruction
  is retired.

### Changed — reference class wired through the real host contracts

- `src/HelloMetadataProvider.php` now implements
  `Phlix\Shared\Plugin\ConfigurableInterface` and
  `Phlix\Shared\Metadata\MetadataSourceInterface` alongside the lifecycle
  contract, so the canonical scaffold demonstrates the two seams it
  previously only told forkers about: `configure()` applies the persisted
  `greeting` (the loader's preferred typed settings channel, called between
  construction and `onEnable()`), and the metadata triad — `sourceName()`
  `example`, media type `movie`, `search('hello')` →
  `getDetails('hello')` → `['title' => <configured greeting>]`, `getImages()`
  empty — is what `Phlix\Plugins\PluginLoader` registers into the metadata
  `SourceRegistry` on enable. `getDetails()` routes the fixture id through
  the existing `lookup()` helper, so the greeting shape lives in one place.
- Class docblocks now tell the shipped truth: the loader is
  `Phlix\Plugins\PluginLoader` in `detain/phlix-server` (the previously
  credited `Phlix\Shared\Plugin\Loader` does not exist), the host never
  calls `lookup()` — which stays as the didactic fixture helper
  `getDetails()` delegates to — and a production provider shapes results
  per the plugin-facing `MetadataSourceInterface::getDetails()`, not the
  server-private `Phlix\Media\Metadata\MetadataProviderInterface`.
- `plugin.json`: the `greeting` setting gains `label` and `description`,
  demonstrating the settings-UI vocabulary the bundled schema supports
  (validated against
  `vendor/detain/phlix-shared/schemas/manifest.schema.json`; the `default`
  mirror and the `version` are untouched).
- `README.md`, `AGENTS.md`, and `CLAUDE.md`: the "What it does" passage
  shrinks from confession to tour guide — the contract trio, the live call
  paths, and the settings seam now read as demonstrated, and the fork
  instructions tell authors to keep the interfaces and replace their bodies.

### Added — manifest-to-contract pins

- `tests/ManifestContractTest.php` (3 tests): the suite never checked the
  manifest-to-contract relationship, so a class rename, a dropped shared
  interface, or a manifest typo shipped green. The new pins decode
  `plugin.json` (failing loudly on malformed JSON in the shared helper),
  prove its `entry` resolves through the Composer autoloader and names
  `HelloMetadataProvider`, assert that the entry class implements the
  shipped trio `LifecycleInterface` / `ConfigurableInterface` /
  `MetadataSourceInterface` (imported from `detain/phlix-shared` — with the
  dev-stubs fallback retired these are the only definitions on the
  classpath), and compare `settings.greeting.default` to the class's
  `DEFAULT_GREETING` constant, pinning the "mirrors the default" docblock
  claim that was previously unverified. Teeth proven by mutation: an entry
  naming a nonexistent class reddens exactly the two entry-dependent pins,
  dropping an interface from the class reddens exactly the conformance pin,
  and diverging the manifest default reddens exactly the mirror pin.
  Suite 42 → 45 tests (153 → 169 assertions); the `AGENTS.md`/`CLAUDE.md`
  Tests inventory names the new file in this same commit.

## 0.1.2 — 2026-11-03

Release stamp: manifest `version` bumped 0.1.1 → 0.1.2 (tag `v0.1.2`) so the
phlix-plugins catalog release entry tracks the new tag — the updater derives
entry versions from `plugin.json` AT the tag, the mechanism that made the
0.1.1 bump necessary. The content of this release is exactly the batches
booked verbatim under the `Unreleased` headings below since `b3ecf24`
(W-min36–39 minors + M-EXAMPLE-07 doc/security passes, the verified README
install/usage rewrite, S440 guard hardening, ubuntu-26.04 CI pin, dependency
security update). Existing entries unchanged (history-verbatim law).

## Unreleased — 2026-10-30

### Fixed — W-min36 minors batch (example minors campaign)

- `src/HelloMetadataProvider.php` no longer anchors its contract story to
  `PHLIX_EXPANSION_PLAN.md` — a file that exists in no estate repo. The
  docblock now names the real provenance: `Phlix\Shared\Plugin\`
  `LifecycleInterface`, published in `detain/phlix-shared` (M-EXAMPLE-03).
- The mangled "Lifecycle notes" docblock interior (nine stray-indented
  lines in the exact sample the estate clones) is re-aligned to the
  block's ` * ` column (M-EXAMPLE-04; also the indent half of
  M-EXAMPLE-16 — the `Squiz.Commenting.DocCommentAlignment` sniff that
  keeps it fixed lands with W-min38).
- `scripts/add-headers.php` `collect()` now really prunes the excluded
  directories (`vendor/`, `.git/`, `generated/`, `node_modules/`,
  `.phpunit.cache/`) via `RecursiveCallbackFilterIterator` — returning
  false stops the descent. The previous `setFlags(CATCH_GET_CHILD)` +
  `continue` idiom pruned nothing; proven red on the old code (files
  under excluded dirs were rewritten) and green on the new
  (M-EXAMPLE-15).

Verified already cured at `99906be` (README rewrite, ancestry-proved,
no re-fix dispatched): fork step 2 now enumerates
`phlix_min_server_version` (M-EXAMPLE-02) and states the event-alias
law — aliases are validation metadata, `subscribedEvents()` binds
(M-EXAMPLE-10).

### Fixed — W-min37 minors batch (example minors campaign)

- `composer.json`: `psr/container` narrowed `^1.1 || ^2.0` → `^2.0`.
  The `^1.1` arm was dead weight — `detain/phlix-shared` itself
  requires `^2.0`, so the lock could only ever resolve 2.x — and the
  template's job is to teach the honest constraint (M-EXAMPLE-05,
  composer half; the README file-count/event-family halves were
  already cured at `99906be`). `composer.lock` re-hashed only
  (`composer update` segfaults in this host's venue, so the new
  content-hash was computed by `Composer\Package\Locker::`
  `getContentHash()` — the tool's own function, oracle-verified against
  the committed pair before applying; `composer validate --strict`
  passes and CI `composer install` resolves the identical tree).
- `.github/workflows/test.yml`: `actions/checkout@v6` (×2) pinned to
  commit `d23441a48e516b6c34aea4fa41551a30e30af803` — the estate
  canonical for checkout v6.1.0, the same SHA the ubuntu-26.04
  migration recorded — so the workflow teaches ONE consistent
  action-pinning posture instead of mixing SHA-pinned `setup-php`/
  `codacy` with a floating major tag (M-EXAMPLE-07).
- Tracked teaching docs (`AGENTS.md`, `CLAUDE.md`,
  `.opencode/skills/metadata-provider-class/SKILL.md`) brought
  current against the tree they describe (M-EXAMPLE-09/11): dead
  `detain/phlix` product link → `detain/phlix-server`;
  `detain/phlix-shared ^0.6` → `^0.21.0` (matching `composer.json`);
  guard suite stated at its measured 28 tests; the "Known drift"
  sections rewritten — the legacy-namespace drift they assert was
  retired at `355c445` (stub, bootstrap and README all carry the live
  `Phlix\Shared\Plugin\LifecycleInterface`), so the
  drift-documentation was itself the drift; the SKILL bootstrap claim
  inverted the same way is corrected; `Branch off main` → `master`
  (the repo has no `main` branch); CLAUDE.md's "phpcs per phpcs.xml"
  comment corrected to what the command actually runs.

### Fixed — W-min38 minors batch (example minors campaign)

- `.gitignore`: `/composer.lock` line removed (M-EXAMPLE-01/06). The
  lock is COMMITTED (the `composer-audit` CI job runs
  `composer audit --locked` and needs it in the checkout), so
  ignoring it taught forks a policy their own CI contradicts.
- `.github/workflows/test.yml` (M-EXAMPLE-08): top-level
  `permissions: contents: read` — every job in this workflow only
  reads the checkout (phpunit/phpstan/phpcs matrix + the locked
  `composer-audit` job), yet the default GITHUB_TOKEN grants write
  scope; the template should demonstrate the least-privilege posture.
- Lint configs given teeth and made authoritative (M-EXAMPLE-16/17):
  `phpstan.neon` paths now cover `scripts` as well as `src` (the audit
  gate script and the header helper were invisible to static
  analysis); `phpcs.xml` gains `<file>scripts</file>` and the
  `Squiz.Commenting.DocCommentAlignment` sniff — the class of mangled
  docblock W-min36 repaired by hand now reddens CI instead of
  recurring (named under Squiz: PHPCS 4.x ships no
  `Generic.Comment.DocCommentAlignment`; verified with `phpcs -i`),
  with `PSR1.Files.SideEffects` excluded for `scripts/*` because CLI
  entry points are side effects by design. The CI steps and composer
  scripts switched to config-driven invocations (`phpstan analyse` /
  `phpcs`, no inline paths or `--standard`) so local and CI lint agree
  — a fork editing `phpstan.neon`/`phpcs.xml` now actually changes
  what CI enforces. Teeth probed: a planted misaligned docblock under
  `scripts/` reddened `composer phpcs`; removal went clean.
- Making `scripts` PHPStan-visible surfaced 9 level-9 findings in
  `scripts/add-headers.php` (the pre-existing 13 minus the 4 the
  W-min36 rewrite dissolved) — all fixed honestly, not baselined: a
  `readFileOrFail()` helper (fail-loud `RuntimeException` instead of
  propagating `file_get_contents`' `false` through `str_contains`/
  `preg_match`/`substr`), and an `instanceof \SplFileInfo` guard
  narrowing the iterator node before `isFile()`/`getExtension()`/
  `getPathname()`. `security-audit-check.php` passed level 9 over
  `scripts` unchanged; its 121-char notice-format line was re-wrapped
  (two adjacent literals — the runtime string is byte-ident, and
  guard test `:610` pins the rendered notice). `composer.json` scripts
  section does not feed the lock `content-hash`, so no lock rotation
  was needed (verified: recomputed hash identical;
  `composer validate --strict` green).
- `AGENTS.md`/`CLAUDE.md` command-truth lines re-aimed at the
  config-driven invocations they now describe.

### Fixed — W-min39 minors batch (example minors campaign)

- `tests/SecurityAuditCheckTest.php` (M-EXAMPLE-12): the plugin-lineage
  parity trio landed — a `LANE_TOKEN` string constant
  (`S440EXAMPLEGUARDW3Q5`), `testThisIsTheS440GateSuite()`
  (self-asserting, real code so it survives tokenisation and stays
  greppable), and `testTheCommittedLockExists()` (asserts the committed
  `composer.lock`: a fork that git-ignored its lock would otherwise
  leave `composer audit --locked` measuring nothing while every other
  guard stayed green), plus the header lane-token line and lineage-port
  story. The guard suite goes 28 → 30 tests — the flagship previously
  taught the family posture it did not itself demonstrate.
- Ghost references removed (M-EXAMPLE-13): `tests/bootstrap.php` and
  `tests/HelloMetadataProviderTest.php` cited a server-side
  `SamplePluginSmokeTest` in `detain/phlix` that exists nowhere in the
  estate. Both docblocks now state the actual law: the dev-stub
  registers only when the real `Phlix\Shared\Plugin\LifecycleInterface`
  is absent, so a bare checkout self-verifies with or without the host
  application on the classpath.
- Tautological tests deleted (M-EXAMPLE-14):
  `test_on_enable_does_not_throw` / `test_on_disable_does_not_throw`
  ended in `assertTrue(true)`; the surviving void-return counterparts
  (`test_on_enable_accepts_container_and_returns_void`,
  `test_on_disable_returns_void`) strictly dominate them — any throw
  already fails those tests and they additionally assert the void
  return. Provider suite 14 → 12 tests. `AGENTS.md`/`CLAUDE.md` count
  pins re-truthed to the measured 30 guard / 12 provider in the same
  commit (suite: 42 tests, 153 assertions, previously 42/151).

### Added — M-EXAMPLE-07 (majors: API-key / outbound-call guidance on the teaching surfaces)

- The README gained **Settings & secrets** and **Outbound calls**
  sections, mirrored into the `metadata-provider-class` skill
  (Critical list + the step-7 aside) and into fork step 4. The
  template now names the blessed config seam explicitly: API keys
  are declared `"secret": true` with `"default": null` (host-masked
  via `Phlix\Plugins\SettingsMasker`, sentinel-kept on save), reach
  the instance only through `ConfigurableInterface::configure()`,
  must never surface raw in logs or returned strings, and upstream
  calls follow the `phlix-plugin-omdb` posture — https, explicit
  timeout, TLS verification on. Docs-only cure; the demo class
  still makes no network call. (The queue's `cured-by: 99906be` was
  adjacent-only: that commit rewrote the install recipe; the
  secret/outbound guidance was proven absent at the tip —
  reconciler true-miss, content-verified before this fix.)

## Unreleased — 2026-10-29

### Changed — docs(readme): make the install/usage recipe actually work

The install recipe was fiction on two independent axes, and the
usage/settings prose described channels the live host does not
consult. Every claim below was re-verified step-by-step against
`phlix-server` at current master and this repo at `5adc4f0`, using
the server's real `HttpInstaller`/`SourceUrlResolver` classes in a
scratch harness.

- **Install**: the pasted URL `raw.githubusercontent.com/.../main/plugin.json`
  404s (the branch is `master`), and even branch-corrected it fails
  the installer's stub arm because this `plugin.json` has no `source`
  field (`Stub plugin.json must contain a "source" field pointing at a
  tarball or zip.`). A GitHub repository-URL paste now stops at the
  installer's R20-02 no-redirect gate: every
  `github.com/.../archive/...` URL answers `302` and the installer
  refuses redirects before extraction. The README documents the
  procedure that verifiably completes (a `file://` tarball through the
  admin form or `php bin/phlix plugin:install`), the remote shapes
  that do answer `200`, and the SV-S2b default-deny /
  `PHLIX_PLUGINS_ALLOW_UNVERIFIED` / catalog-pin rules — including
  that the catalog click path currently hits the same redirect wall
  (server-side hop owed; reported upstream, not papered over here).
- **What it does / Use**: `lookup()` is labelled for what it is — a
  didactic method with no host call site. The contracts the host
  actually consults are named: `MetadataSourceInterface` (the
  `instanceof` gate in `PluginLoader::enable()` that registers a
  first-class metadata source) and `ConfigurableInterface::configure()`
  (the loader's "ONLY channel" for settings delivery — which is why
  the `greeting` override is stored but never reaches the instance).
  The `$container->get(...)` usage snippet, which never worked, is
  replaced by the in-process demo the test suite actually runs.
- **Coordinates**: every link pointed at `github.com/detain/phlix`,
  which 404s. Re-pointed to `detain/phlix-server`,
  `detain/phlix-docs` (`docs/plugins/{developer-guide,manifest,install-from-url,install-from-catalog,trusted-plugin-list}.md`),
  and the canonical manifest schema in `detain/phlix-shared`
  (`schemas/manifest.schema.json` — the server validates through
  `ManifestSchema` against that bundled file, not the retired
  in-tree `docs/plugins/manifest.schema.json` path the old text named).
- **Fork tour**: corrected the claims the walk exposed — event
  aliases are validation metadata (`subscribedEvents()` is what
  binds; families are `phlix.playback.*`/`phlix.library.*`/
  `phlix.user.*`, no `auth` family), the file counts, the audit-gate
  keep-it warning, and the publish step (a raw `plugin.json` paste is
  not an install path without a `source` stub).

No PHP behavior changed; the `greeting`/`lookup()` limitations are the
template's known majors (M1/M2 in the review queue), documented
truthfully here rather than papered over.
