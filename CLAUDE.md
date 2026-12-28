# phlix-plugin-example

Reference **metadata-provider** plugin for [Phlix](https://github.com/detain/phlix-server): one `final` PHP class exercising the plugin contract trio (lifecycle, settings delivery via `configure()`, metadata source). PHPUnit `^12.5`, depends on `detain/phlix-shared` (version constraint: see `composer.json`, the single source of truth).

## Commands

```bash
composer install          # install deps incl. detain/phlix-shared (VCS repo)
vendor/bin/phpunit        # run the full test suite (phpunit.xml)
vendor/bin/phpunit --filter test_returns_hello_world_for_known_fixture_path
```

Regenerate the autoloader and lint after adding or renaming a class:

```bash
composer dump-autoload                       # regenerate PSR-4 map after adding a class under src/
php -l src/HelloMetadataProvider.php         # lint the entry class
composer validate                            # check composer.json is well-formed
composer phpstan                             # vendor/bin/phpstan analyse — corpus stated once in AGENTS.md, §Static analysis
composer phpcs                               # vendor/bin/phpcs — corpus stated once in AGENTS.md, §Static analysis
php scripts/security-audit-check.php         # security gate: audit the whole lock (require + require-dev)
php scripts/add-headers.php                  # idempotent @copyright/@license header insertion
```

The static-analysis corpus (paths, level, and every named relaxation) is declared once in **`AGENTS.md`, §Static analysis — the real corpus**; do not restate it here or elsewhere — a fork that copies this file inherits the pointer, not a second claim that can drift from `phpstan.neon`/`phpcs.xml`.

## Architecture

- **Entry**: `src/HelloMetadataProvider.php` — implements the shared trio `ConfigurableInterface` + `LifecycleInterface` + `MetadataSourceInterface`; `configure()` applies the persisted `greeting`, and the metadata triad answers the `hello` fixture (`search('hello')` → `getDetails('hello')` → `['title' => $greeting]`, routed through the didactic `lookup()` the host never calls).
- **Manifest**: `plugin.json` — `entry` FQCN, `settings.greeting` (default `"Hello, World"`, with `label`/`description` for the settings UI), `events: []`, `phlix_min_server_version`; `version` is `0.1.2`.
- **Package**: `composer.json` — PSR-4 `Phlix\PluginExample\` → `src/`, `Phlix\PluginExample\Tests\` → `tests/`.
- **Tests**: counts are stated as methods / executed cases measured live (2026-12-27) — providers expand under execution, so a bare "N tests" is always one of the two; re-derive at every roll with `grep -c 'public function test'` per file and `vendor/bin/phpunit --list-tests` (full derivation note in `AGENTS.md`, §Architecture). `tests/HelloMetadataProviderTest.php` — 37 methods / 51 cases (two methods ride the 8-row `unusableGreetingSettings` provider, one rides the 1-row `absentGreetingSettings` provider) covering the `configure()` absorb rule, the PSR-3 diagnostics route, the `search()` → `getDetails()` pair, a line-for-line pin of the README in-process demo, `lookup()`, `subscribedEvents()`, and the `onEnable()`/`onDisable()` no-ops; `tests/ManifestContractTest.php` — 6 pins that keep `plugin.json` load-bearing (the `entry` class autoloads and is the reference class, it implements the shipped contract trio, the `greeting` default mirrors the class constant, `events` matches the entry class's subscriptions, `type` round-trips through the shared manifest type enum, and `name` keeps the `phlix-plugin-` prefix); `tests/SecurityAuditCheckTest.php` — 39 guard tests that execute `scripts/security-audit-check.php` and parse `.github/workflows/test.yml`, and since S-example-023 also pin the corpus censuses against the committed lock and the roll-discipline law against `CHANGELOG.md` (the 2026-12-27 wave cure widened that guard to convict any commit whose diff touches `composer.lock`, not just `chore(deps)`-subjected ones; the reachability guard is pinned against composer's real clean-audit envelope — the two payload keys are declared constants the guard body reads, and composer 2.10's clean shape, which omits the reachability key, is convicted green); `tests/AddHeadersIdempotencyTest.php` — 7 tests that execute `scripts/add-headers.php` against a scratch tree; bootstrap `tests/bootstrap.php` requires the Composer autoloader (which loads `detain/phlix-shared`). Suite total at this commit: 103 cases, 561 assertions.
- **Scripts**: `scripts/security-audit-check.php` — runs `composer audit --locked --format=json` over the whole lock, labels each finding `[require]`/`[require-dev]`, blocks on any advisory, and floors the corpus (`MIN_AUDITED_PACKAGES` 28, `MIN_AUDITED_DEV_PACKAGES` 24); `scripts/add-headers.php` — inserts the `@copyright`/`@license` file docblock.
- **Config**: `phpunit.xml` (bootstrap + `src` coverage, cobertura report); `phpstan.neon` and `phpcs.xml` — level, corpus and named relaxations declared once in `AGENTS.md`, §Static analysis. **CI**: `.github/workflows/test.yml` runs install + phpunit + PHPStan + PHPCS on push to `master`/`main` and on PRs, uploading coverage to Codacy from the `8.3` matrix leg only, then a final `composer-audit` job running `php scripts/security-audit-check.php`.

## Conventions

- `declare(strict_types=1);` at top of every `.php` file, below a `@copyright`/`@license` docblock; `final` classes; a default-scalar constructor parameter, not dependency injection.
- Namespace `Phlix\PluginExample\`, one class per file under `src/`.
- Lifecycle: `onEnable(ContainerInterface)`, `onDisable()`, `subscribedEvents(): array` — keep `onEnable()` cheap, do work in listeners. Persisted settings arrive only through `configure(array $settings)` (`ConfigurableInterface`).
- Reference fixtures via `HelloMetadataProvider::FIXTURE_PATH`, never a hardcoded path.
- Plugin `name` must start with `phlix-plugin-`; bump `version` in `plugin.json`.
- Never add `--no-dev`, `continue-on-error`, or an `if:` condition to the `composer-audit` job, and keep it last in `.github/workflows/test.yml` — `tests/SecurityAuditCheckTest.php` fails on each.

## Known drift

The single drift ledger is **`AGENTS.md`, §Known drift** — it enumerates the open doc-currency items (each with the queue step that cures them) and flips to "None open" only when the currency batch lands. Do not keep a second list here.

Historical, for context: the legacy-namespace drift (`Phlix\Plugins\Contract\LifecycleInterface`) was retired in `355c445`. The offline contract stub `dev-stubs/LifecycleInterface.php` and the `interface_exists` fallback in `tests/bootstrap.php` were removed once `detain/phlix-shared` became a hard Composer dependency: `Phlix\Shared\Plugin\LifecycleInterface` now resolves solely from the autoloader, as do the README and `tests/`.

## Git & tooling

Branch off `master`, one concern per PR:

```bash
git checkout master && git pull && git checkout -b feature/<concern>
```

- No project-specific MCP servers needed; the GitHub MCP (if enabled) covers PRs for `https://github.com/detain/phlix-plugin-example.git`.
- Tracked agent context under `.claude/`: `skills/` (project skills `fork-as-starter`, `metadata-provider-class`, `plugin-manifest`, `phpunit-test`, the generic PHP/PHPUnit skills, and the Caliber skills `find-skills`, `save-learning`, `setup-caliber` that keep agent configs synced), `rules/`, and `hooks/`. `.claude/settings.json` is deliberately untracked (it hardcodes a machine-specific `caliber` path); see the `.claude/*` block in `.gitignore`.

<!-- caliber:managed:pre-commit -->
## Before Committing

**IMPORTANT:** Before every git commit, you MUST ensure Caliber syncs agent configs with the latest code changes.

First, check if the pre-commit hook is already installed:
```bash
grep -q "caliber" .git/hooks/pre-commit 2>/dev/null && echo "hook-active" || echo "no-hook"
```

- If **hook-active**: the hook handles sync automatically — just commit normally. Tell the user: "Caliber will sync your agent configs automatically via the pre-commit hook."
- If **no-hook**: run Caliber manually before committing:
  1. Tell the user: "Caliber: Syncing agent configs with your latest changes..."
  2. Run: `caliber refresh && git add CLAUDE.md .claude/ .opencode/ 2>/dev/null`
  3. After it completes, briefly tell the user what Caliber updated. Then proceed with the commit.

**Valid `caliber refresh` options:** `--quiet` (suppress output) and `--dry-run` (preview without writing). Do not pass any other flags — options like `--auto-approve`, `--debug`, or `--force` do not exist and will cause errors.

**`caliber config`** takes no flags — it runs an interactive provider setup. Do not pass `--provider`, `--api-key`, or `--endpoint`.

If `caliber` is not found, tell the user: "This project uses Caliber for agent config sync. Run /setup-caliber to get set up."
<!-- /caliber:managed:pre-commit -->

<!-- caliber:managed:learnings -->
## Session Learnings

Read project learnings for patterns and anti-patterns from previous sessions.
These are auto-extracted from real tool usage — treat them as project-specific rules.
<!-- /caliber:managed:learnings -->

<!-- caliber:managed:model-config -->
## Model Configuration

Recommended default: `claude-sonnet-4-6` with high effort (stronger reasoning; higher cost and latency than smaller models).
Smaller/faster models trade quality for speed and cost — pick what fits the task.
Pin your choice (`/model` in Claude Code, or `CALIBER_MODEL` when using Caliber with an API provider) so upstream default changes do not silently change behavior.

<!-- /caliber:managed:model-config -->

<!-- caliber:managed:sync -->
## Context Sync

This project uses [Caliber](https://github.com/caliber-ai-org/ai-setup) to keep AI agent configs in sync across Claude Code, Cursor, Copilot, and Codex.
Configs update automatically before each commit via `caliber refresh`.
If the pre-commit hook is not set up, run `/setup-caliber` to configure everything automatically.
<!-- /caliber:managed:sync -->
