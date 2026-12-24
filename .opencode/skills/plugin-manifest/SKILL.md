---
name: plugin-manifest
description: Edits the plugin.json manifest for a Phlix plugin — entry FQCN, typed settings with defaults, event aliases, version, and phlix_min_server_version. Use when the user says 'update manifest', 'add a setting', 'subscribe to an event', 'bump plugin version', 'change the greeting default', or directly edits plugin.json. Validates that entry maps to a real class implementing the shipped contracts, settings defaults mirror in-class constants, and name keeps the phlix-plugin- prefix. Do NOT use for composer.json dependency changes (use composer tooling) or PHP source/logic edits in src/ (edit the class directly).
paths:
  - plugin.json
---
# Edit the Phlix plugin.json manifest

> **Parity law:** this file is the `.opencode` mirror of
> `.claude/skills/plugin-manifest/SKILL.md` — the twins must stay in sync, and
> any edit to one is copied to the other in the same commit.

The manifest is the single source of truth the host's `Phlix\Plugins\PluginLoader` (in `phlix-server`) reads to instantiate, configure, and gate a plugin; it is validated against the JSON Schema bundled in `detain/phlix-shared` (`vendor/detain/phlix-shared/schemas/manifest.schema.json`). Five fields are mirrored by tests in `tests/ManifestContractTest.php` — `entry` (autoloads, is the reference class, implements the shipped trio), `settings.greeting.default` (equals the class constant), `events` (equals the `subscribedEvents()` keys canonicalized through `EventNameMap`), `type` (round-trips through `ManifestType`), and `name` (keeps the `phlix-plugin-` prefix). The rest — `version`, `phlix_min_server_version`, `signature`, and a setting's `type`/`label`/`description`/`link`/`link_text`/`tier`/`secret`/`required` (plus the `default` of any setting other than `greeting`) — are host-side metadata no test pins. Changing a mirrored field without the matching code (or vice versa) reddens CI; changing the manifest outside the mirror can still break the plugin at load or install time.

## Critical

- **`plugin.json` MUST stay valid JSON** — no trailing commas, no comments, double-quoted keys. Run `php -r 'json_decode(file_get_contents("plugin.json"), false, 512, JSON_THROW_ON_ERROR); echo "OK\n";'` after every edit. A malformed manifest makes the plugin unloadable.
- **`entry` MUST be the FQCN of a `final` class in `src/` that implements `Phlix\Shared\Plugin\LifecycleInterface`** — and, for a `metadata-provider`, `Phlix\Shared\Metadata\MetadataSourceInterface` plus `Phlix\Shared\Plugin\ConfigurableInterface` (otherwise the plugin installs and enables but is never consulted; `tests/ManifestContractTest.php` pins all three) — with namespace backslashes escaped as `\\` (e.g. `"Phlix\\PluginExample\\HelloMetadataProvider"`). The PSR-4 prefix in `composer.json` (`Phlix\PluginExample\` → `src/`) must resolve it.
- **A `settings` default MUST mirror the in-class fallback constant.** `settings.greeting.default` (`"Hello, World"`) matches `HelloMetadataProvider::DEFAULT_GREETING` (pinned by `test_manifest_greeting_default_mirrors_the_class_constant` in `tests/ManifestContractTest.php`). If you change one, change the other in the same edit or the loader default and the code default diverge. The persisted value reaches the instance only through `configure(array $settings)`.
- **A secret is never a manifest default.** Declare API keys with `"secret": true` and `"default": null` (see the README **Settings & secrets** section).
- **`name` MUST start with `phlix-plugin-`** and **`version` MUST be bumped** on any behavioral manifest change (SemVer in `plugin.json`).
- This skill edits **only `plugin.json`**. Touching `composer.json` `require`, or PHP logic in `src/`, is out of scope — hand those off.

## Canonical manifest shape

Matches `plugin.json` as of 2026-12-01 (re-read the live manifest before copying this block — it is the example plugin's current shape, not a frozen contract).

```json
{
    "name": "phlix-plugin-example",
    "version": "0.1.2",
    "phlix_min_server_version": "1.2.0",
    "type": "metadata-provider",
    "entry": "Phlix\\PluginExample\\HelloMetadataProvider",
    "events": [],
    "settings": {
        "greeting": {
            "type": "string",
            "required": false,
            "default": "Hello, World",
            "label": "Greeting",
            "description": "Title this metadata source returns for the demo fixture. ..."
        }
    },
    "signature": null
}
```

A `settings` entry is an object keyed by setting name; each entry speaks the schema's **nine-key vocabulary** (semantics verified against `vendor/detain/phlix-shared/schemas/manifest.schema.json`, which allows nothing else inside an entry — `additionalProperties: false`):

| Key | In schema | Semantics |
|---|---|---|
| `type` | required | Value type. `"string"`, `"int"`/`"integer"`, `"bool"`/`"boolean"`, `"float"`, `"array"` — `integer`/`boolean` are accepted aliases of `int`/`bool`. |
| `required` | optional | Bool — whether the host requires an operator-supplied value. `required: true` is fine alongside `"default": null` for secrets; the host null-fills (see README **Settings & secrets**). |
| `secret` | optional | Bool — marks the value a host-managed secret: the admin settings UI masks the stored value (`***`) and the configure-form save keeps the stored secret when the mask sentinel round-trips unchanged. The flag, not the key's name, makes a setting a secret. |
| `default` | optional | Any JSON matching `type` (schema leaves it unconstrained); it is the loader-side fallback and MUST mirror the entry class's `private const`. `null` for secrets. |
| `label` | optional | Human-readable field label shown in the plugin settings UI. |
| `description` | optional | Help text shown beneath the field in the plugin settings UI. |
| `link` | optional | URI — URL where the operator obtains this value (e.g. an API-key signup or docs page), rendered as a help link beside the field. |
| `link_text` | optional | Anchor text for `link`; the settings UI falls back to a generic label when absent. |
| `tier` | optional | `"standard"` or `"advanced"` — grouping consumed by the settings UI (`SettingsMasker`/`PluginFieldHelp`). When omitted (or unrecognized) the host folds the field to `standard` — never hidden behind the Advanced toggle; `required` fields are always rendered `standard` whatever the manifest declares (`SettingsMasker::normaliseTier`; the vendored schema's `tier` description predates that fold). |

`events` is a flat JSON array of manifest **aliases** such as `"phlix.playback.started"` (schema pattern `^phlix\.[a-z]+(?:\.[a-z_]+)+$`), each checked against `Phlix\Shared\Plugin\EventNameMap` — never class-strings; empty for metadata providers. `signature` stays `null` until the plugin is signed for distribution.

## Type→contract map

`type` is a declared label, not a behavior switch. The host validates it against the schema's 11-value enum (`vendor/detain/phlix-shared/schemas/manifest.schema.json`, same set as `Phlix\Shared\Plugin\ManifestType`) and persists it verbatim (`phlix-server` `PluginRepository::upsert()`), but `PluginLoader` never branches on it — what registers is decided by which interfaces the `entry` instance implements. The single place the server reads the type value is `PluginAdminController::buildOAuthRedirectUrl()`: the admin UI offers an OAuth callback URL only for a `scrobbler`. Cites below name symbols, not line numbers — server files move; grepping the named symbol locates the behavior at any tip (verified against phlix-server master 2026-12-23).

| `type` value | Required interface(s) | Host registry |
|---|---|---|
| `"metadata-provider"` | `Phlix\Shared\Metadata\MetadataSourceInterface` (plus `ConfigurableInterface` — or a public `configure(array)` method — when the manifest ships `settings`: required for settings delivery, not enforced at enable; see below) | `Phlix\Media\Metadata\Resolution\SourceRegistry` — `PluginLoader::wire()` checks the interface and registers. This repo's own type. |
| `"subtitle-provider"` | `Phlix\Shared\Subtitle\SubtitleSourceInterface` | `Phlix\Media\Subtitles\SubtitleSourceRegistry` — `PluginLoader::wire()`. Live: `phlix-plugin-opensubtitles`. |
| `"ui-theme"` | `Phlix\Theming\ThemeSourceInterface` (supplies the token map; `ThemeSourceRegistry` refuses off-allowlist values) | `Phlix\Theming\ThemeSourceRegistry` — `PluginLoader::wire()`; an invalid definition fails enable with `PluginEnableException` after unwiring. Replaced the never-called declarative `"theme": {"css": "..."}` manifest block (S84; that `registerFromPlugin` reader was deleted at S227). |
| `"auth-provider"` | `Phlix\Shared\Auth\ProviderInterface` (on the provider object the plugin builds) | `Phlix\Auth\AuthProviderRegistry` — no `PluginLoader` arm; providers self-register from `onEnable()`, the pattern of the server-bundled plugins (`Phlix\Plugins\Ldap\Plugin::onEnable()`, `Phlix\Plugins\Oidc\Plugin::onEnable()`, `Phlix\Plugins\Github\Plugin::onEnable()` — each calls `AuthProviderRegistry::registerProvider()`). |
| `"scrobbler"` | none dedicated — a `LifecycleInterface` class that subscribes via `subscribedEvents()` and attaches through `Phlix\Common\Events\ListenerRegistry` | no type-keyed registry; this is the one server-read type (`PluginAdminController::buildOAuthRedirectUrl()`, OAuth callback offer). Live: `phlix-plugin-trakt` (`TraktPlugin::subscribedEvents()`), `phlix-plugin-lastfm`. |
| `"library-type"` | `Phlix\Media\Library\LibraryTypeInterface` | host-internal — its only implementer today is the server's own `MusicLibraryType`; there is no plugin registration path. |
| `"tuner"` | `Phlix\LiveTv\Tuners\TunerDriverInterface` | host-internal — the `Iptv`/`Dvbt`/`HdHomeRun` drivers all live inside `phlix-server`; no plugin path. |
| `"arr-integration"` | `Phlix\Shared\Arr\ArrClientInterface` (shared client-library vocabulary, not a registration contract) | none — the server wires `Phlix\Shared\Arr\RadarrClient` internally (`src/Server/Arr/CustomFormatSyncer.php`); nothing keys off the type. |
| `"notifier"`, `"transcoder-hook"`, `"analytics-sink"` | no host interface exists for these today | none — declaring one is schema-legal, and the plugin then rides only the generic `LifecycleInterface` + `events` path. No official plugin uses these three types yet. |

Every type still requires `Phlix\Shared\Plugin\LifecycleInterface` — that half IS enforced: `PluginLoader::wire()` throws on enable without it. The settings half is an asymmetry, not a parallel: a manifest shipping `settings` delivers them through one of three channels — `Phlix\Shared\Plugin\ConfigurableInterface`, a public `configure(array)` method (the loader's documented duck-typed compatibility hook), or, for the legacy shape only, constructor injection: an entry whose constructor REQUIRES an `array` parameter gets the persisted settings bound to it inside `instantiateEntry` when container autowiring fails (`wire()`'s settings-delivery carve-out comment; the fallback is implemented by `instantiateEntry()` → `fallbackOrThrow()` → `makeWithSettings()`). With none of the three, `PluginLoader::applyPersistedSettings()` returns silently and `enable()` still succeeds — `wire()`'s own words, an enabled plugin 'would run with empty settings'. One typed loader arm has no enum member of its own: an entry implementing `Phlix\Media\Metadata\Writer\MetadataWriterInterface` is registered into `Phlix\Media\Metadata\Writer\MetadataWriterRegistry` (`PluginLoader::wire()`) — a metadata *writer* fork declares `"type": "metadata-provider"` and adds that interface. Enable/disable is a leak-free cycle: `disable()` delegates its process-local teardown to `unwireLocalProcess()`, which unsubscribes the plugin's listeners and drops all four capability registrations — metadata, subtitle, theme, and writer. The separate wire-failure rollback, private `unwire()`, is narrower by design — listeners plus metadata/subtitle/writer, with no theme arm, since it runs precisely when the theme registration was the step that refused.

## Instructions

1. **Read `plugin.json` before editing.** Note current `version`, `entry`, and the `settings` keys. Verify it parses with the `php -r` JSON check above. Verify before proceeding to the next step.

2. **Add or change a setting.** Add a key under `settings` with `type`/`required`/`default`, e.g.:
   ```json
   "settings": {
       "greeting": { "type": "string", "required": false, "default": "Hello, World" },
       "language": { "type": "string", "required": false, "default": "en" }
   }
   ```
   Then open `src/HelloMetadataProvider.php` and confirm the matching `private const` default exists and that `configure(array $settings)` reads the key (the host delivers persisted settings only through `ConfigurableInterface::configure()`, once, before `onEnable()`). If you add a NEW setting, the entry class needs a `private const` default for the fallback and a `configure()` branch that absorbs a usable value and keeps the last good one otherwise. Verify the `default` JSON type equals the declared `type` before proceeding.

3. **Subscribe to an event.** Append the event's manifest alias to the `events` array:
   ```json
   "events": ["phlix.playback.started"]
   ```
   The alias is **validation metadata**: the host's fail-fast check rejects any alias outside `Phlix\Shared\Plugin\EventNameMap`'s families (`phlix.playback.*`, `phlix.library.*`, `phlix.user.*` — there is no `phlix.auth.*`). What actually subscribes the listener is `subscribedEvents()` in the entry class, returning `[EventClass::class => 'methodName']` keyed by the FQCN the alias maps to (`EventNameMap::fromAlias()`) — keep the two in agreement. Keep `onEnable()` cheap; do work in the listener method. Verify the alias appears in `EventNameMap::aliases()` before proceeding.

4. **Change the `entry` class.** Set `entry` to the new FQCN with `\\` escaping. Confirm a `final class` of that name exists in `src/`, `implements LifecycleInterface`, and is reachable via the `composer.json` PSR-4 map. Run `vendor/bin/phpunit` — the suite instantiates the entry class. Verify tests pass before proceeding.

5. **Bump the version.** Increment `version` in `plugin.json` using SemVer (patch for a default tweak, minor for a new setting/event, major for a breaking entry change). This is REQUIRED for any change made in steps 2–4. Uses the version you read in Step 1 as the base.

6. **Validate the whole manifest.** Run the JSON check, then `vendor/bin/phpunit`. Both must pass. If you changed a setting default, grep that the in-class constant matches: confirm `DEFAULT_GREETING` (or the relevant const) in `src/HelloMetadataProvider.php` equals the new `default`.

## Examples

**User says:** "Add a `language` setting defaulting to `en` and bump the version."

**Actions taken:**
1. Read `plugin.json` — current `version` is `0.1.2` (matches the canonical block above as of 2026-12-01), settings has only `greeting`.
2. Add `"language": { "type": "string", "required": false, "default": "en" }` under `settings`.
3. Add `private const DEFAULT_LANGUAGE = 'en';` to `HelloMetadataProvider` and a `configure()` branch that absorbs a usable `language` string, so the fallback mirrors the manifest and the persisted value reaches the instance.
4. Bump `version` to `0.2.0` (new setting = minor bump).
5. Run `php -r '...JSON_THROW_ON_ERROR...'` → `OK`, then `vendor/bin/phpunit` → green.

**Result:** Valid manifest with two typed settings, code default matching manifest default, version `0.2.0`.

## Common Issues

- **`vendor/bin/phpunit` fails with `Class "Phlix\PluginExample\Foo" not found` after editing `entry`:** The FQCN in `entry` has no matching class in `src/`, or backslashes weren't double-escaped. Fix: ensure `"entry"` uses `\\` and the class file exists under `src/` per the PSR-4 prefix `Phlix\PluginExample\` → `src/`. Run `composer dump-autoload` if you just added the file.
- **`Syntax error` from the `json_decode` check:** Trailing comma or comment in `plugin.json`. JSON forbids both — remove the trailing comma after the last array/object element.
- **`test_manifest_greeting_default_mirrors_the_class_constant` fails:** The `settings.greeting.default` in the manifest no longer matches `HelloMetadataProvider::DEFAULT_GREETING`. Set both to the same string.
- **Loader rejects the plugin with a version/min-server error:** `phlix_min_server_version` is higher than the running Phlix server. Lower it to a version the host actually provides — derive it from the oldest server tag that contains every feature your code uses (README **Fork as a starter** step 2; current example: `1.2.0`) — or upgrade the host.
- **Plugin name rejected at install:** `name` does not start with `phlix-plugin-`. Rename it to the `phlix-plugin-<slug>` form.
- **Install rejects an `events` entry:** the value is a class-string or an alias outside `EventNameMap` (e.g. `phlix.auth.*`). Use an alias from `EventNameMap::aliases()`.
- **Contract namespace:** the only lifecycle contract is `Phlix\Shared\Plugin\LifecycleInterface` from `detain/phlix-shared` (a hard Composer dependency); the old `Phlix\Plugins\Contract\LifecycleInterface` name and the `dev-stubs/` fallback were retired and exist nowhere in this tree.