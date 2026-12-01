# phlix-plugin-example — Agent Guide

Reference **metadata-provider** plugin for [Phlix](https://github.com/detain/phlix-server): one `final` PHP class exercising the plugin contract trio (lifecycle, settings delivery via `configure()`, metadata source). PHP `>=8.3`, PHPUnit `^12.5`, depends on `detain/phlix-shared` (VCS repo; the version constraint lives only in `composer.json` — the single source of truth, so it is deliberately not restated here).

## Commands

```bash
composer install          # install deps incl. detain/phlix-shared
vendor/bin/phpunit        # run the suite defined by phpunit.xml
vendor/bin/phpunit --filter test_subscribed_events_is_empty
```

```bash
composer phpstan          # vendor/bin/phpstan analyse — reads phpstan.neon (level 9 over src/ + scripts/)
composer phpcs            # vendor/bin/phpcs — reads phpcs.xml (PSR-12 + docblock-alignment sniff over src/ + scripts/)
php scripts/security-audit-check.php   # security gate: audits the whole lock (require + require-dev)
```

## Architecture

- **Entry**: `src/HelloMetadataProvider.php` — implements the shared trio `ConfigurableInterface` + `LifecycleInterface` + `MetadataSourceInterface`; `configure()` applies the persisted `greeting`, and the metadata triad answers the `hello` fixture (`search('hello')` → `getDetails('hello')` → `['title' => $greeting]`, routed through the didactic `lookup()` the host never calls).
- **Manifest**: `plugin.json` — `entry`, `settings.greeting` (default `"Hello, World"`, with `label`/`description` for the settings UI), `events: []`, `phlix_min_server_version`, `version` `0.1.2`.
- **Package**: `composer.json` — PSR-4 `Phlix\PluginExample\` → `src/`, tests → `tests/`.
- **Tests**: `tests/HelloMetadataProviderTest.php` (41 tests: the `configure()` absorb rule — string applied, missing/empty-string/non-string kept — the `search()` → `getDetails()` pair, a line-for-line pin of the README in-process demo, `lookup()`, `subscribedEvents()`, and the `onEnable()`/`onDisable()` no-ops), `tests/ManifestContractTest.php` (6 pins proving `plugin.json` is load-bearing: the `entry` class autoloads and is named, it implements the shipped contract trio, the `greeting` default mirrors the class constant, `events` matches the entry class's subscriptions, `type` round-trips through the shared manifest type enum, and `name` keeps the `phlix-plugin-` prefix), `tests/SecurityAuditCheckTest.php` (30 guard tests that execute `scripts/security-audit-check.php` and parse `.github/workflows/test.yml`), bootstrap `tests/bootstrap.php`; config `phpunit.xml`.
- **Scripts**: `scripts/security-audit-check.php` — `composer audit --locked --format=json` over the whole lock, findings labelled `[require]`/`[require-dev]`, blocking on advisories, corpus floored at `MIN_AUDITED_PACKAGES` 28 / `MIN_AUDITED_DEV_PACKAGES` 24; `scripts/add-headers.php` — idempotent `@copyright`/`@license` header insertion.
- **Lint config**: `phpstan.neon` (level 9 over `src` and `scripts`), `phpcs.xml` (PSR-12 via `<rule ref="PSR12"/>` — PHPCS 4.x uses `ref`, not `name` — plus `Squiz.Commenting.DocCommentAlignment`, with `PSR1.Files.SideEffects` excluded for the `scripts/` entry points).
- **CI**: `.github/workflows/test.yml` runs install + phpunit + PHPStan + PHPCS on push to `master`/`main` and on PRs, and uploads the phpunit cobertura coverage report to Codacy from the `8.3` matrix leg only; a final `composer-audit` job runs `php scripts/security-audit-check.php`.

## Conventions

- `declare(strict_types=1);` everywhere, below a `@copyright`/`@license` docblock; `final` classes; a default-scalar constructor parameter (`__construct(string $greeting)`), not dependency injection.
- Namespace `Phlix\PluginExample\`; lifecycle `onEnable(ContainerInterface)` / `onDisable()` / `subscribedEvents(): array` — keep `onEnable()` cheap. Persisted settings arrive only through `configure(array $settings)` (`ConfigurableInterface`).
- Use `HelloMetadataProvider::FIXTURE_PATH` in tests; assert with `assertSame()`; stub the container with `createStub(ContainerInterface::class)` for `onEnable()` — a stub, not a mock: the lifecycle hooks set no expectations on the container.
- Plugin `name` must start with `phlix-plugin-`.
- Never add `--no-dev`, `continue-on-error`, or an `if:` condition to the `composer-audit` job, and keep it last in `.github/workflows/test.yml` — `tests/SecurityAuditCheckTest.php` fails on each.

## Known drift

- None open. The historical legacy-namespace drift (`Phlix\Plugins\Contract\LifecycleInterface`) was retired in `355c445`. The offline contract stub `dev-stubs/LifecycleInterface.php` and the `interface_exists` fallback in `tests/bootstrap.php` were removed once `detain/phlix-shared` became a hard Composer dependency: `Phlix\Shared\Plugin\LifecycleInterface` now resolves solely from the autoloader, so there is no local stub to keep in sync.

## Git

- Branch off `master`; one concern per PR. Remote: `https://github.com/detain/phlix-plugin-example.git`.

<!-- caliber:managed:pre-commit -->
## Before Committing

**IMPORTANT:** Before every git commit, you MUST ensure Caliber syncs agent configs with the latest code changes.

First, check if the pre-commit hook is already installed:
```bash
test -f .git/hooks/pre-commit && grep -q "caliber" .git/hooks/pre-commit && echo "hook-active" || echo "no-hook"
```

- If **hook-active**: the hook handles sync automatically — just commit normally. Tell the user: "Caliber will sync your agent configs automatically via the pre-commit hook."
- If **no-hook**: run Caliber manually before committing:
  1. Tell the user: "Caliber: Syncing agent configs with your latest changes..."
  2. Run: `caliber refresh && git add CLAUDE.md .claude/ .opencode/ AGENTS.md`
  3. After it completes, briefly tell the user what Caliber updated. Then proceed with the commit.

**Valid `caliber refresh` options:** `--quiet` (suppress output) and `--dry-run` (preview without writing). Do not pass any other flags — options like `--auto-approve`, `--debug`, or `--force` do not exist and will cause errors.

**`caliber config`** takes no flags — it runs an interactive provider setup. Do not pass `--provider`, `--api-key`, or `--endpoint`.

If `caliber` is not found, read `.claude/skills/setup-caliber/SKILL.md` and follow its instructions to install Caliber.
<!-- /caliber:managed:pre-commit -->

<!-- caliber:managed:learnings -->
## Session Learnings

Read project learnings for patterns and anti-patterns learned from previous sessions.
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
If the pre-commit hook is not set up, read `.claude/skills/setup-caliber/SKILL.md` and follow the setup instructions.
<!-- /caliber:managed:sync -->
