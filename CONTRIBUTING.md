# Contributing to phlix-plugin-example

This repo is the reference plugin template every Phlix plugin fork
copies, so the bar for a change here is: a stranger can verify it.
The detailed laws live in the agent-facing guides (`AGENTS.md`,
`CLAUDE.md`); this file is the human entry point that points at them.
Nothing here restates a law — each bullet names the one surface where
it lives, so a correction only has to happen once.

## The gates every change must pass

CI runs these; run them locally before opening a PR:

```bash
composer install
vendor/bin/phpunit                         # the suite defined by phpunit.xml
composer phpstan                           # static analysis
composer phpcs                             # coding-standard check
php scripts/security-audit-check.php       # dependency audit gate
```

- **Static corpus** — the level, paths and every named relaxation for
  PHPStan and PHPCS are declared once in
  [`AGENTS.md`, § Static analysis — the real corpus](AGENTS.md). The
  README, `CLAUDE.md` and `.claude/rules/` point there; do not restate
  the corpus anywhere new.
- **Tests** — `tests/` is analysed, not exempt; test methods use
  `test_snake_case_*` names. Some tests are guard tests that read this
  repo's own files — `tests/SecurityAuditCheckTest.php` executes the
  audit script and parses `.github/workflows/test.yml`. If you change
  what a guard test pins, change the pin in the same PR.
- **Audit gate** — `scripts/security-audit-check.php` audits the whole
  lock (require + require-dev) and blocks on any advisory. Never add
  `--no-dev`, `continue-on-error`, or an `if:` condition to the
  `composer-audit` CI job, and keep that job last in
  `.github/workflows/test.yml` — the guard tests fail on each.

## House conventions

Stated in [`AGENTS.md`, § Conventions](AGENTS.md):
`declare(strict_types=1);` under a `@copyright`/`@license` docblock,
`final` classes, one class per file under `src/`, reference fixtures
via `HelloMetadataProvider::FIXTURE_PATH`, persisted settings arriving
only through `configure()`.

## Manifest, version, changelog

- Plugin `name` must start with `phlix-plugin-`; bump `version` in
  `plugin.json` alongside your change.
- Notable changes get a `CHANGELOG.md` entry; dependency rolls are
  recorded there too, with a `chore(deps):` commit subject (the
  forward policy declared in `CHANGELOG.md`).
- The release runbook will live in `RELEASE.md` once it lands (queue
  step S-example-028); until then, releases are cut by maintainers.

## Forking this template

Work through [`README.md`, § Fork as a starter](README.md) — it names
every field that carries the template's identity. Keep this file in
your fork: it is written to survive the rename, and it is the human
entry doc your contributors will look for.
