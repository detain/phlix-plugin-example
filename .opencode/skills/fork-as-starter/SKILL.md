---
name: fork-as-starter
description: Forks this phlix-plugin-example template into a new `phlix-plugin-` package: renames the PSR-4 prefix in composer.json, the name/entry/version in plugin.json, rewrites the class under src/, and replaces the suite under tests/, then verifies with composer dump-autoload + phpunit. Use when the user says 'fork this plugin', 'use this as a starter', 'create a new plugin from this', or 'scaffold a new phlix plugin'. Do NOT use for routine edits to the existing HelloMetadataProvider example, adding a feature to this repo in place, or bumping the version of this package.
paths:
  - composer.json
  - plugin.json
  - src/**/*.php
  - tests/**/*.php
  - scripts/**/*.php
---
# Fork as Starter

> **Parity law:** this file is the `.opencode` mirror of
> `.claude/skills/fork-as-starter/SKILL.md` — the twins must stay in sync, and
> any edit to one is copied to the other in the same commit.

Turn this reference repo into a fresh `phlix-plugin-<slug>` package. Six files carry the old identity (`composer.json`, `plugin.json`, `src/HelloMetadataProvider.php`, `tests/HelloMetadataProviderTest.php`, `tests/ManifestContractTest.php`, `README.md`), the `Phlix\PluginExample\Tests` namespace also heads `tests/SecurityAuditCheckTest.php`, and two values are this repo's own: the `SOURCE_NAME` slug (`'example'`) and the `@copyright` line `scripts/add-headers.php` stamps. Every rename must stay consistent or the autoloader and PHPUnit break. `tests/bootstrap.php` needs no change — it only requires `vendor/autoload.php`. The agent-doc trees — `AGENTS.md`, `CLAUDE.md`, `.claude/rules/`, and both skill trees (`.claude/skills/`, `.opencode/skills/`) — carry the old identity too, and Steps 1–7 never reach them: Step 8 does.

## Critical

- **Namespace law for new plugins** (owner ruling 2026-12-27, recorded `go` for `phlix-plugin-example::S-example-026`): the flat two-segment root `Phlix\Plugin<NsSuffix>\` taught below IS the estate standard for a new plugin, with `Phlix\Plugin<NsSuffix>\Tests\` over `tests/` and a role-named entry class (`TmdbMetadataProvider`, not `TmdbPlugin`). The deeper roots some older siblings carry — `Phlix\Plugins\<Category>\<Name>\` (anilist, lastfm, omdb, trakt) and `Phlix\Plugin\<Name>\` (musicbrainz), each with a `<Name>Plugin` entry class — are **grandfathered**: they keep their shape, nothing migrates, and no new package starts there. The law is documentation-only: `PluginLoader::enable()` instantiates whatever FQCN `plugin.json` `entry` names once `class_exists()` resolves it. The full statement is README **Fork as a starter**; keep this skill, its `.claude` twin and the README telling one rule.
- The plugin slug MUST start with `phlix-plugin-` (e.g. `phlix-plugin-tmdb`). Enforced by convention in `plugin.json` `name`; reject any slug that does not.
- The PSR-4 namespace prefix in `composer.json`, the `namespace` line in `src/`, the `use` import + class reference in `tests/`, and the `entry` FQCN in `plugin.json` MUST all agree. A mismatch on any one yields `Class "..." not found`.
- Reset `plugin.json` `version` to `"0.1.0"` — you are starting a new package, not continuing this one. Never carry over `0.1.0`→higher history.
- Keep `composer.json` `require` (`php`, `psr/container`, and `detain/phlix-shared` at the constraint already pinned there) intact — the new plugin needs the same shared contracts. Keep the `repositories` VCS entry for `detain/phlix-shared` while that package is fetched from GitHub; drop or replace it only once you resolve it from Packagist or your own source.
- Do the work on a branch off `master`, one concern per PR (per CLAUDE.md). Never commit the rename half-done.
- **The inherited agent docs are part of the rename.** `AGENTS.md`, `CLAUDE.md`, `.claude/rules/*.md` and both skill trees ship this template's name, class and namespace, so a fork that stops at Step 7 ships an agent guide describing someone else's plugin. Rewrite them (Step 8). Never satisfy an identity check by deleting those trees wholesale, and never rewrite `CHANGELOG.md` — history names the template it was written about.

## Instructions

Derive two tokens first and reuse them everywhere:
- **slug** — kebab, `phlix-plugin-<x>` (composer name suffix, plugin.json name).
- **NsSuffix** — StudlyCase of `<x>` (e.g. `tmdb` → `Tmdb`), used as `Phlix\\Plugin<NsSuffix>\\`.
Confirm both tokens with the user before editing. Verify the slug starts with `phlix-plugin-` before proceeding.

### Step 1 — Rewrite `composer.json`
Edit these keys (leave `require`, `require-dev`, `repositories`, `config` untouched):
```json
"name": "detain/phlix-plugin-<x>",
"description": "<one-line description of the new provider>",
"keywords": ["phlix", "phlix-plugin", "<type>", "<x>"],
"homepage": "https://github.com/detain/phlix-plugin-<x>",
"autoload":     { "psr-4": { "Phlix\\Plugin<NsSuffix>\\": "src/" } },
"autoload-dev": { "psr-4": { "Phlix\\Plugin<NsSuffix>\\Tests\\": "tests/" } }
```
Verify: `grep -R "PluginExample" composer.json` returns nothing before the next step.

### Step 2 — Rewrite `plugin.json`
Uses NsSuffix from Step 1 for `entry`.
```json
{
    "name": "phlix-plugin-<x>",
    "version": "0.1.0",
    "phlix_min_server_version": "1.2.0",
    "type": "metadata-provider",
    "entry": "Phlix\\Plugin<NsSuffix>\\<NewClass>",
    "events": [],
    "settings": { },
    "signature": null
}
```
**The `settings` object is pinned by the suite you keep in Step 4.** The retained `tests/ManifestContractTest.php` ships `test_manifest_greeting_default_mirrors_the_class_constant`, which demands a `settings.greeting` object with a string `default` equal to a `DEFAULT_GREETING` constant on the entry class — both of which the literal `{ }` above deletes. Ship one of two choices, never a mix: **(a)** keep a greeting-equivalent setting whose `default` is mirrored by a private constant on `<NewClass>` (the reference shape), or **(b)** rewrite that pin to your fork's real settings/constant, or drop it when you ship `"settings": { }`. Step 2 blanked to `{ }` plus Step 4's untouched pin reddens the fork's first `phpunit` run.

Keep `events: []` unless the plugin subscribes to PSR-14 events. Pick `<NewClass>` (e.g. `TmdbMetadataProvider`) — you create this file in Step 3. The shipped `phlix_min_server_version` `1.2.0` is this template's honest floor (its registration and `configure()` seams both first land in server v1.2.0) — for your fork, re-derive it rather than copying it: run `git describe --contains <feature-sha>` against `phlix-server` for every server feature you depend on and keep the oldest tag those return (README **Fork as a starter** step 2). Verify: `name` starts with `phlix-plugin-` and `entry` matches `Phlix\Plugin<NsSuffix>\<NewClass>`.

### Step 3 — Rewrite the class under `src/`
Uses the namespace from Step 1 and `<NewClass>` from Step 2. Rename `src/HelloMetadataProvider.php` to the new class file under `src/` (`git mv`), then replace its contents following the existing shape — the same three shared contracts the reference implements, because the host consults a metadata provider only through them:
```php
<?php

/**
 * <One-line summary of the new provider>.
 *
 * @copyright <year> <Your Name> <you@example.com>
 * @license   MIT
 */

declare(strict_types=1);

namespace Phlix\Plugin<NsSuffix>;

use Phlix\Shared\Metadata\MetadataSourceInterface;
use Phlix\Shared\Plugin\ConfigurableInterface;
use Phlix\Shared\Plugin\LifecycleInterface;
use Psr\Container\ContainerInterface;

final class <NewClass> implements ConfigurableInterface, LifecycleInterface, MetadataSourceInterface
{
    /** Stable slug the host keys this source on in metadata.provider_priority. */
    public const SOURCE_NAME = '<x>';

    private ?ContainerInterface $container = null;

    /** @param array<string, mixed> $settings */
    public function configure(array $settings): void
    {
        // The ONLY channel for persisted settings/API keys: absorb usable values,
        // keep the last good value otherwise. Secrets: "secret": true, "default": null.
    }

    public function onEnable(ContainerInterface $container): void
    {
        $this->container = $container; // keep cheap — loader is in the request path
    }

    public function onDisable(): void
    {
        $this->container = null;
    }

    /** @return array<class-string, string|callable> */
    public function subscribedEvents(): array
    {
        return [];
    }

    public function sourceName(): string
    {
        return self::SOURCE_NAME;
    }

    /** @return list<non-empty-string> */
    public function supportedMediaTypes(): array
    {
        return ['movie'];
    }

    // search() → getDetails()/getImages() is the triad the host pipeline drives:
    // do the real upstream work here, non-blocking — async/cooperative HTTP on the
    // host's Workerman event loop (https, explicit timeout + TLS verify are its floor).
    public function search(string $query, array $options = []): array
    {
        return [];
    }

    public function getDetails(string $externalId, array $options = []): array
    {
        return [];
    }

    public function getImages(string $externalId): array
    {
        return [];
    }
}
```
Rules carried from the example: the `@copyright`/`@license` file docblock before `declare(strict_types=1);`, `final` class, one class per file, constructor defaults only — the host does NOT dependency-inject: persisted settings arrive through `configure()` and the container through `onEnable()` — the shared contracts from `detain/phlix-shared` (`Phlix\Shared\Plugin\LifecycleInterface` is the only lifecycle contract — there is no other namespace). `PluginLoader::enable()` registers the entry into the metadata `SourceRegistry` only when it is `instanceof MetadataSourceInterface`, so a fork that drops it installs and enables but is never consulted. The reference's `lookup()` is a didactic helper the host never calls — drop it, or keep it only as a fixture helper behind `getDetails()`. Reference any test fixture via a `public const` on the class, never a hardcoded literal. Copy the PHPDoc `@param`/`@return` shapes from `src/HelloMetadataProvider.php` so `composer phpstan` (level 9) stays green. If you chose Step 2 option (a), mirror the setting default in a `private const` on the class — the retained `ManifestContractTest` pin asserts the pair. Verify the new file passes `php -l`.

### Step 4 — Replace the suite under `tests/`
Uses namespace + class from Steps 1–3. `git mv tests/HelloMetadataProviderTest.php` to the new test file under `tests/` and rewrite:
```php
<?php

/**
 * Tests for <NewClass>.
 *
 * @copyright <year> <Your Name> <you@example.com>
 * @license   MIT
 */

declare(strict_types=1);

namespace Phlix\Plugin<NsSuffix>\Tests;

use Phlix\Plugin<NsSuffix>\<NewClass>;
use PHPUnit\Framework\TestCase;

final class <NewClass>Test extends TestCase
{
    public function test_subscribed_events_is_empty(): void
    {
        $this->assertSame([], (new <NewClass>())->subscribedEvents());
    }
}
```
Keep `phpunit.xml` and `tests/bootstrap.php` as-is (`bootstrap="tests/bootstrap.php"`, suite dir `tests`, coverage `src`). Test method names use `snake_case` matching the existing suite (`test_returns_..._for_...`). The suite is three test files plus the bootstrap — handle the other two too:
- `tests/ManifestContractTest.php`: keep it, renaming its namespace and the `HelloMetadataProvider` references to `<NewClass>` — it pins that `plugin.json` `entry` resolves and implements all three shared contracts, and that a settings default mirrors its class constant. The greeting-mirror pin must agree with what you shipped in Step 2: leave it asserting the mirrored pair only under option (a); under option (b) rewrite it to your fork's real settings/constant (same mirror relationship, your keys and names) or drop it — an unmodified pin over `"settings": { }` fails on the fork's first run.
- `tests/SecurityAuditCheckTest.php`: **keep it** (rename only its namespace), together with `scripts/security-audit-check.php` and the `composer-audit` job in `.github/workflows/test.yml` — that trio is the estate's whole-lock audit gate, and the guard test reddens the build if you neuter it. **Mint a fresh lane token** while you are in this file: `S440EXAMPLEGUARDW3Q5` is this repo's identity within the estate-wide S440 gate census, and it appears in **three** places — the `Lane token:` line of the class docblock, the `private const LANE_TOKEN` declaration in the test, and the `const LANE_TOKEN` declaration in `scripts/security-audit-check.php` (the census greps the shipped gate, so the script carries the identity too; `testThisIsTheS440GateSuite()` no longer holds a fourth literal — it reads the constant and enforces the mint). Replace it with your own token in the same shape — `S440` + your uppercase slug + `GUARD` + a 4-character tail (e.g. `S440TMDBGUARDK7P2`, slug derived from your `plugin.json` `name` exactly as the test derives it) — in all three, then verify with `grep -R "S440EXAMPLEGUARDW3Q5" tests/ scripts/` (empty): the docblock line is the site a two-place rewrite leaves behind, and the token is kept in three places precisely so it stays greppable identity. The suite enforces the mint: `testThisIsTheS440GateSuite()` pins the token's shape, its slug segment against the one derived from YOUR `plugin.json` at runtime, and the script-side copy against the suite-side one — so a fork that renamed its manifest but kept the example's token reddens its own first run instead of silently re-asserting the template's identity in the census.

Verify: `grep -R "HelloMetadataProvider\|PluginExample" tests/ src/` returns nothing.

### Step 5 — Fork chores: audit floors + file headers
There is no dev stub to align: `detain/phlix-shared` is a hard Composer dependency and `tests/bootstrap.php` only requires `vendor/autoload.php`, so the real contracts always resolve. Two chores ride with the audit gate kept in Step 4:
- **Re-pin both audit floors.** Regenerate the lock first — `composer update` (or delete `composer.lock` and run `composer install`) — then re-measure your own `composer.lock` and set `MIN_AUDITED_PACKAGES` and `MIN_AUDITED_DEV_PACKAGES` in `scripts/security-audit-check.php` — the shipped values are measured on this repo's lock — and update the restated copies (`MIN_PACKAGES`/`MIN_DEV_PACKAGES` in `tests/SecurityAuditCheckTest.php`) in the same commit; `testFloorsMatchTheScript()` reddens when the two disagree. **Commit the regenerated `composer.lock`** alongside the re-pinned floors: CI runs a plain `composer install`, which resolves the *committed* lock, so a lock you measured but never shipped leaves the fork's floors pinned to a graph CI never audits. Measuring after a bare `composer install` is the trap: install resolves the checked-in lock, so the fork pins the template's dependency graph as its own, and Composer's content-hash staleness warning is a notice, not a stop.
- **Own the copyright line.** Delete `scripts/add-headers.php`, or re-parameterize its `@copyright` line with your own name before running it — as shipped it stamps this repo's author onto every file. Fix the docblocks already present in `src/`, `tests/` and `scripts/` the same way.

### Step 6 — Regenerate autoload + run tests
The PSR-4 prefix changed in Step 1, so the autoloader map is stale:
```bash
composer dump-autoload
vendor/bin/phpunit
```
Verify: phpunit reports OK with 0 failures. If `vendor/` is absent, run `composer install` first.

### Step 7 — README + repo metadata (shipped code and manifests only)
Replace `phlix-plugin-example` / `HelloMetadataProvider` / `PluginExample` / the `example` source slug references in `README.md`, plus the shipped-code leftovers Steps 1–5 do not name: the `src/`/`tests/` file-map keys and the summary line in `scripts/add-headers.php`, and the `@package Phlix\PluginExample` and `{@see \Phlix\PluginExample\Tests\…}` docblocks in `scripts/security-audit-check.php`.

Verify against a **named list** of the shipped surfaces:

```bash
grep -Rn "PluginExample\|phlix-plugin-example\|HelloMetadataProvider" \
  composer.json plugin.json src tests scripts README.md
```

Empty output means the rename is complete across the code that ships, both manifests and the README. Do not verify with a repo-wide `--include='*.md'` sweep: that sweep also reads `AGENTS.md`, `CLAUDE.md`, `.claude/`, `.opencode/` and `CHANGELOG.md`, which still name the template at this point in the ritual (Step 8) or name it forever (the changelog), so it can only be made to pass by deleting documentation.

### Step 8 — Rewrite the agent-doc identity
Everything renamed so far is what a *human* reads. What an *agent* reads first still describes this template: `AGENTS.md`, `CLAUDE.md`, `.claude/rules/*.md`, `.claude/skills/**/SKILL.md` and `.opencode/skills/**/SKILL.md` each carry `phlix-plugin-example`, `HelloMetadataProvider` or `Phlix\PluginExample` (among them `.claude/skills/phpunit-test/SKILL.md`, `.claude/rules/testing-patterns.md` and this skill's own text). Stop here and your fork ships an agent guide with the wrong package name, the wrong `plugin.json` version, the wrong audit floors and the wrong test counts — and any automation that trusts those docs acts on the lie.

Rewrite with the Step 1 tokens:

- **`AGENTS.md` and `CLAUDE.md`** — the title, the `Phlix\Plugin<NsSuffix>\` namespace, the entry-class and test-file names, the `plugin.json` version and settings, the `vendor/bin/phpunit --filter` examples, the `MIN_AUDITED_*` floors you re-pinned in Step 5, and the remote URL. Where a restated number is now wrong (the per-file test counts, the pin counts), correct it or delete the count: a doc asserting a stale number is worse than one that states none.
- **`.claude/rules/*.md`** — the class and namespace references in the lifecycle, testing and security-audit rules.
- **Both skill trees** — `.claude/skills/` and `.opencode/skills/`. They are not identical mirrors; handle whichever files exist in each. The project skills that teach this repo's shape (`metadata-provider-class`, `plugin-manifest`, `phpunit-test`) need the rename. `fork-as-starter` describes *this repo as a template*: keep it only if your fork is itself meant to be forked, and then rewrite it to your own identity — otherwise delete it from both trees.

Verify against the named agent-doc surfaces:

```bash
grep -Rn "PluginExample\|phlix-plugin-example\|HelloMetadataProvider" \
  AGENTS.md CLAUDE.md .claude/rules .claude/skills .opencode/skills
```

Empty output means the fork no longer claims to be the example. Two ways to get an empty grep are both wrong:

- **Deleting the trees to silence the check.** `git rm -r .claude/rules .claude/skills` passes the grep and leaves the fork with no agent guidance at all. If you truly want no agent context, remove it as its own deliberate commit that says so — never as a way to make a verification go green.
- **Rewriting `CHANGELOG.md` or any other history.** Those lines record what the template shipped. They are outside both named lists on purpose.

## Examples

**User says:** "Fork this plugin into a TMDB metadata provider."

**Actions taken:**
1. Tokens: slug `phlix-plugin-tmdb`, NsSuffix `Tmdb`, class `TmdbMetadataProvider`. Confirm with user.
2. `composer.json` → name `detain/phlix-plugin-tmdb`, PSR-4 `Phlix\PluginTmdb\` → `src/`, dev `Phlix\PluginTmdb\Tests\` → `tests/`.
3. `plugin.json` → name `phlix-plugin-tmdb`, version `0.1.0`, entry `Phlix\PluginTmdb\TmdbMetadataProvider`, settings adds an `api_key` declared `"type": "string", "required": true, "secret": true, "default": null` — a secret never carries a real key as `default`; the manifest ships in your public archive (README **Settings & secrets**).
4. `git mv` the entry class under `src/` to the new name; rewrite namespace `Phlix\PluginTmdb`, class `final class TmdbMetadataProvider implements ConfigurableInterface, LifecycleInterface, MetadataSourceInterface`, `SOURCE_NAME = 'tmdb'`.
5. `git mv` the test file under `tests/` to match; namespace `Phlix\PluginTmdb\Tests`; repoint `ManifestContractTest` at `TmdbMetadataProvider` and rewrite its greeting-mirror pin to the fork's `api_key` (or drop it — a null-default secret has no mirrored constant to assert); rename `SecurityAuditCheckTest`'s namespace only.
6. Re-pin both audit floors (script + guard test) from the new lock; re-parameterize the `@copyright` line in `scripts/add-headers.php`.
7. `composer dump-autoload && vendor/bin/phpunit`.
8. README + the `scripts/` identity leftovers (Step 7 above), then the agent docs (Step 8 above): `AGENTS.md`, `CLAUDE.md`, `.claude/rules/*` and both skill trees renamed — `fork-as-starter` deleted from both, since a TMDB provider is not a template — and `CHANGELOG.md` left alone.

**Result:** `vendor/bin/phpunit` → `OK`; both named-list greps empty (Step 7 over shipped code + manifests + README, Step 8 over the agent docs). New `phlix-plugin-tmdb` package on a branch off `master`, ready for real `search()`/`getDetails()` work.

## Common Issues

- **`PHP Fatal error: Interface "Phlix\Shared\Plugin\LifecycleInterface" not found`** → `detain/phlix-shared` is not installed. Run `composer install` and confirm `ls vendor/detain/phlix-shared`. Do not add a local stub or an `interface_exists` guard — the package is a hard dependency.
- **`testThisIsTheS440GateSuite` reddens the fork's first run** → you kept the example's `S440EXAMPLEGUARDW3Q5` while `plugin.json` carries your name (the slug segment must be derived from it), or you rotated only some of the three sites (class docblock `Lane token:` line, test `LANE_TOKEN` constant, script `LANE_TOKEN` constant). Fix per Step 4: mint one fresh token in the documented shape and land it in all three.
- **`testFloorsMatchTheScript` or the audit-floor test fails** → you re-pinned one copy of the floors but not the other, or skipped the re-measure. Fix per Step 5.
- **`test_manifest_greeting_default_mirrors_the_class_constant` reddens the fork's first run** → Step 2 shipped `"settings": { }` (or settings without a mirrored default) while Step 4 kept the reference mirror pin untouched. Fix per Step 2/Step 4: keep a greeting-equivalent default mirrored by a constant, or rewrite the pin to your fork's real settings/constant.
- **`Class "Phlix\Plugin<NsSuffix>\<NewClass>" not found`** in tests → you renamed `src/`/`composer.json` but skipped `composer dump-autoload`. Run it (Step 6). If still failing, `grep -R "namespace " src/ tests/` and confirm both equal the PSR-4 prefix in `composer.json`.
- **`No tests executed`** → test file class is not `final class <NewClass>Test extends TestCase` or its namespace doesn't match `autoload-dev`. Confirm `Phlix\Plugin<NsSuffix>\Tests` in both `composer.json` and the test file.
- **phpunit passes but the host can't load the plugin** → `plugin.json` `entry` FQCN doesn't match the real class, or `name` lacks the `phlix-plugin-` prefix. Re-check Step 2 against the class file from Step 3.
- **`The "detain/phlix-shared" ... could not be found`** on `composer install` → you removed the `repositories` VCS entry. Restore `{ "type": "vcs", "url": "https://github.com/detain/phlix-shared.git" }` in `composer.json`.
- **Leftover identity** → run the Step 7 named-list grep over `composer.json plugin.json src tests scripts README.md`; any hit is a missed rename. Do not widen it to `.` with `--include='*.md'` — that sweep reads the agent docs (Step 8) and `CHANGELOG.md` too, so it is unsatisfiable by construction.
- **The fork's `AGENTS.md`/`CLAUDE.md` still describe `HelloMetadataProvider`** (wrong version, wrong `MIN_AUDITED_*` floors, wrong test counts) → you stopped at Step 7. Run the Step 8 rewrite and verify with its named-list grep over `AGENTS.md CLAUDE.md .claude/rules .claude/skills .opencode/skills`; rewrite those docs rather than deleting them to silence the grep.
