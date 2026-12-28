# phlix-plugin-example

[![tests](https://github.com/detain/phlix-plugin-example/actions/workflows/test.yml/badge.svg)](https://github.com/detain/phlix-plugin-example/actions/workflows/test.yml)

> Reference **metadata-provider** plugin for [Phlix](https://github.com/detain/phlix-server)
> — the smallest plugin that demonstrates the wiring a real host
> (the running `phlix-server` instance) consults.

This repo is the canonical hello-world template for Phlix plugin
authors. It does almost nothing on purpose — but it is wired exactly
like a real plugin:

- it implements the three shared contracts a metadata provider is
  consulted through (`LifecycleInterface` +
  `ConfigurableInterface` + `MetadataSourceInterface`);
- it answers the metadata triad with a fixed greeting for one
  well-known fixture, and delivers the manifest `greeting` setting
  through `configure()`;
- it ships with a CI workflow plus PHPUnit tests, so you can fork
  it as a starter.

Read **"What it does"** below for the call-path tour — `lookup()` is
a didactic helper the host never calls, and the live call paths are
named there.

## What it does

The host drives this plugin through three contracts, all implemented:

- **Lifecycle** — `Phlix\Shared\Plugin\LifecycleInterface`
  (`onEnable()`, `onDisable()`, `subscribedEvents()`): the
  instantiate/enable/disable contract the loader runs every plugin
  through.
- **Settings delivery** — `Phlix\Shared\Plugin\ConfigurableInterface`
  (`configure(array $settings)`). Per the loader's own words this is
  "the ONLY channel by which a plugin receives its configured API
  keys/options" (`Phlix\Plugins\PluginLoader` in `phlix-server`,
  applied once between construction and `onEnable()`). That is how an
  operator's `greeting` change reaches the instance: `plugin.json`
  seeds the persisted settings store at install, the admin Plugins
  panel edits the stored value, and `configure()` delivers that store
  — and it is the seam this template exists to demonstrate. The
  ordering ceremony is pinned from both sides:
  `test_recording_entry_observes_configure_before_on_enable()` replays
  the loader's call order through a recording entry double, and
  `test_configured_greeting_survives_the_enable_ceremony()` drives the
  real provider through `configure()` → `onEnable()` and reads the
  delivered greeting back.
- **Metadata pipeline** —
  `Phlix\Shared\Metadata\MetadataSourceInterface`
  (`sourceName()`, `supportedMediaTypes()`, `search()`,
  `getDetails()`, `getImages()`). `PluginLoader::enable()` registers
  an entry instance into the metadata `SourceRegistry` **only** when
  it is `instanceof` that interface — a clone that drops it installs
  and enables but is never consulted.

Through the triad, the reference source is `example`
(`sourceName()`, the slug an admin adds to a
`metadata.provider_priority` list — priority only orders the
consults; enabling the plugin is what admits per-item calls), it is
registered for `movie` items (`supportedMediaTypes()`), and its
methods answer as follows:

- `search('hello')` returns `[['id' => 'hello', 'title' => 'Hello, World']]`
  — the fixture, best-match first; any other query returns `[]`.
- `getDetails('hello')` returns `['title' => 'Hello, World']`; any
  other id returns `[]`. It routes through `lookup()`, below, so the
  fixture shape lives in one place.
- `getImages()` always returns `[]` — the reference ships no artwork,
  and an empty map is the contract-legal way to say so.

> **`lookup()` is a didactic method: the host never calls it.** There
> is no plugin-entry `lookup()` call site anywhere in
> `phlix-server/src`. It is the shape this template shipped before the
> triad wiring landed, kept as the fixture helper
> `getDetails()` delegates to — calling
> `lookup('/test/hello.mkv')` returns `['title' => 'Hello, World']`
> (any other path `[]`), but the live path into that code is the triad
> above. Forkers replace the triad bodies, not `lookup()` alone.

The live metadata plugins (e.g.
`phlix-plugin-omdb`) show the production arms of the same triad; the
[developer guide](https://github.com/detain/phlix-docs/blob/master/docs/plugins/developer-guide.md)
tours the contracts.

> **Dated caveat (2026-12-01) on that guide**
> (`phlix-docs/docs/plugins/developer-guide.md`): its tour of this
> template predates the current code in four places. (1) Its
> file-by-file tour and §10 still teach the `dev-stubs/` fallback
> pattern; those stubs were retired from this repo once
> `detain/phlix-shared` became a hard Composer dependency (see
> **AGENTS.md**, "Known drift"). (2) Its `composer.json` tour and
> pin advice say PHP `>=8.1`; this template requires `>=8.3`
> (**Requirements** below). (3) Its install example pastes a
> `.../phlix-plugin-example/main/plugin.json` raw URL — `main/`
> 404s; this repo's only branch is `master`, so use the `master/`
> form. (4) Its entry-class tour frames `lookup()` as the contract
> method, a framing that predates the triad: the live path is the
> triad above and `lookup()` is didactic. Where the guide and this
> README disagree, trust this README and the code; the correction
> lives with the guide's own repo (`detain/phlix-docs`).

## Manifest type

This template declares `"type": "metadata-provider"` in `plugin.json`. The
value is validated and persisted by the host but never branches registration:
the interfaces the entry class implements decide what gets wired. The
plugin-manifest skill's **Type→contract map** section
([`.claude/skills/plugin-manifest/SKILL.md`](.claude/skills/plugin-manifest/SKILL.md))
maps all eleven schema types to their required interfaces and host registries,
with `phlix-server` line numbers as of 2026-12-01.

## Install

The plugin is unsigned by design (`signature: null`) — the host logs a
warning and proceeds, because the trusted-key allowlist ships empty.
Install into a running Phlix server:

1. Log in as an admin user (`users.is_admin = 1`).
2. Open the admin **Plugins** section at `/app/admin/plugins` (the
   legacy `/admin/plugins` path redirects there).
3. Use the **Install from URL** panel. The installer accepts three
   flavours: a repository URL (rewritten to its default-branch
   tarball by `SourceUrlResolver`), a direct archive URL
   (`*.zip`, `*.tar.gz`, `*.tgz`), or a **stub** `plugin.json` whose
   `source` field points at such an archive.

   What works as of 2026-12-23:

   - **Local archive (procedure verified step by step as of 2026-12-23):**
     from one directory above your checkout, package the plugin — a
     single root directory is flattened automatically:

     ```bash
     tar czf /tmp/phlix-plugin-example.tar.gz \
         --exclude='*/vendor' --exclude='*/.git' phlix-plugin-example
     ```

     Then paste `file:///tmp/phlix-plugin-example.tar.gz` into the
     **Install from URL** panel, or run the same install from the
     server's CLI (from the `phlix-server` install directory):

     ```bash
     php bin/phlix plugin:install file:///tmp/phlix-plugin-example.tar.gz
     ```

     `file://` sources are exempt from both the HTTPS-only gate and
     the pin requirement below — they are operator-local bytes. They
     are not unconditionally trusted, though: when the operator
     configures local source roots — the `PHLIX_PLUGINS_LOCAL_SOURCES`
     env var or the `local_sources_roots` key of `config/plugins.php`
     on the server — every `file://` install must resolve inside one
     of those roots, or it is refused. Both knobs are default-off;
     with neither set, any path the server can read is accepted.
   - **A remote archive that answers `200` with no redirect** (e.g.
     a self-hosted artifact download ending in `.tar.gz`/`.zip`), or a
     stub `plugin.json` whose `source` names one. Remote, un-pinned
     sources are refused by the loader's default-deny — nothing
     remote is installed without verification:
     `Refusing to install unverified plugin source …` — unless the
     source matches a catalog entry carrying `ref` + `artifactSha256`
     (this repo is listed in the official
     [`detain/phlix-plugins`](https://github.com/detain/phlix-plugins)
     catalog), or the operator sets `PHLIX_PLUGINS_ALLOW_UNVERIFIED=1`
     as an escape hatch (logs a warning). A catalog *install* click
     resolves to a `github.com/.../archive/...` fetch, so the curated
     path rides the vetted hop described below on a host that carries
     it — the hop's exception was introduced for exactly that fetch
     path, and following
     GitHub's canonical `Location` (rather than raw `codeload`
     aliases) keeps the bytes equal to the catalog's `artifactSha256`
     pins. On a host build without the hop the curated click still
     dies at the 302 refusal below. HTTPS-only applies unless
     `PHLIX_PLUGINS_ALLOW_HTTP=1` (the admin endpoint stays
     HTTPS/`file://`-only regardless).

   ⚠ **A GitHub URL paste completes only on a server build that
   carries the vetted-archive-hop exception — on `phlix-server`
   master since 2026-11-05 (`45922861`).** Every
   `https://github.com/OWNER/REPO/archive/…` URL answers `302`, and
   the installer's SSRF gate still refuses redirects before
   extraction —
   with exactly one vetted exception, checked as a pure header
   predicate (`vettedGitHubArtifactRedirect`) ahead of the refusal: a
   single 3xx whose lone `Location` names
   `https://codeload.github.com/{same owner}/{same repo}/` in the
   `tar.gz`/`zip` shape with a non-empty ref (no port, userinfo, query
   or fragment) is re-requested as one terminal leg under every other
   unchanged gate. A second redirect, a mismatched owner/repo, or any
   foreign redirect target is still refused byte-identically:
   `HTTP redirects are not allowed (received HTTP/1.1 302 Found)`.
   As of 2026-12-23 no release tag carries the exception (the
   newest, `v1.2.3`, predates it), so on a released host a GitHub
   paste still fails; derive the boundary the way **Fork as a
   starter** step 2
   teaches — `git describe --contains 45922861` in a `phlix-server`
   checkout names the first tag shipping the hop (until the next cut
   it errors, and that error is itself the answer: no released build
   has it). The recipe this README used to print — paste the
   `raw.githubusercontent.com/.../main/plugin.json` URL — fails twice
   over regardless of the hop: the branch is `master` (that URL
   404s), and even corrected, this manifest has no `source` field, so
   the stub arm throws
   `Stub plugin.json must contain a "source" field pointing at a
   tarball or zip.`

4. The server downloads (or copies) the archive, validates the
   manifest with `Phlix\Plugins\Manifest\ManifestSchema` against the
   JSON Schema bundled in
   [`detain/phlix-shared`](https://github.com/detain/phlix-shared/blob/master/schemas/manifest.schema.json),
   checks `phlix_min_server_version`, verifies any signature, runs
   `composer install --no-dev` (with `--no-scripts --no-plugins` — the
   host's RCE kill-switch for install hooks), and stores a row in the
   `plugins` table. The plugin lands **disabled** by default.
5. Flip the toggle in the table to enable it.

The same operations are reachable via the JSON API —
`POST /api/v1/admin/plugins/install` with body `{"url": "..."}`, then
`POST /api/v1/admin/plugins/{name}/enable`; see
[`docs/plugins/install-from-url.md`](https://github.com/detain/phlix-docs/blob/master/docs/plugins/install-from-url.md)
for the `curl` recipes, and
[`docs/plugins/install-from-catalog.md`](https://github.com/detain/phlix-docs/blob/master/docs/plugins/install-from-catalog.md)
for the curated one-click path.

## Use

On a live host, install and enable the plugin (see **Install**); the
loader configures it from the persisted settings and registers it as
the `example` metadata source, so `search('hello')` /
`getDetails('hello')` answer for movie items — with the operator's
`greeting` override applied.

The in-process demo below mirrors that host path and echoes each
call's payload — a successful run prints, rather than staying silent
— and `tests/HelloMetadataProviderTest.php` pins it line for line
(`test_readme_in_process_demo_holds`) alongside behavioral tests for
the `configure()` absorb rule (missing, empty-string and non-string
`greeting` values keep the last good greeting) and the `search()` →
`getDetails()` pair. The block below is a complete PHP file — header
and autoloader included — so it runs as written from the repo root
once `composer install` has resolved `detain/phlix-shared`:

```php
<?php
require 'vendor/autoload.php';

$provider = new \Phlix\PluginExample\HelloMetadataProvider();
$provider->configure(['greeting' => 'Bonjour, Monde']); // the host's settings channel
echo json_encode($provider->search('hello')), PHP_EOL;         // [{"id":"hello","title":"Bonjour, Monde"}]
echo json_encode($provider->getDetails('hello')), PHP_EOL;     // {"title":"Bonjour, Monde"}
echo json_encode($provider->lookup('/test/hello.mkv')), PHP_EOL; // {"title":"Bonjour, Monde"} (didactic helper)
echo json_encode($provider->lookup('/anything/else')), PHP_EOL;  // []
```

The fixture path lives at
`Phlix\PluginExample\HelloMetadataProvider::FIXTURE_PATH` if you want
to reference it from tests.

## Settings

`plugin.json` is the canonical source for the keys below — it carries
the declaration and the `default` the host seeds into its persisted
settings store at install (`PluginLoader::defaultSettings()` and
`updateSettings()` in `phlix-server`). The admin **Plugins** panel's
configure form edits the stored values
(`PUT /api/v1/admin/plugins/{name}/settings`), and the loader delivers
the store to the instance through `configure()` alone.

| Setting | Label | Type | Required | Default | Edit path | Description |
|---------|-------|------|----------|---------|-----------|-------------|
| `greeting` | Greeting | string | No | `Hello, World` | admin Plugins panel → configure form | Title this metadata source returns for the demo fixture. Demonstrates the settings seam: the host delivers the persisted value through `ConfigurableInterface::configure()`. |

The `Default` cell is copied from `plugin.json`
(`settings.greeting.default`), and `tests/ManifestContractTest.php`
pins that default to the class's `DEFAULT_GREETING` constant — edit
`plugin.json` first and mirror the change here and in the constant.

An unusable stored `greeting` (a missing key, a non-string, or the
empty string) never aborts enabling: `configure()` keeps the last good
value and writes one PSR-3 record naming the setting key and the
received value's `get_debug_type()` — never the value itself, per the
logging rule under **Settings & secrets** — so a misconfigured store is
visible in the server log instead of presenting as a greeting that
silently refuses to change. The sink and the levels it carries are the
subject of **Logging** below.

## Settings & secrets

A real fork outgrows the demo quickly — usually by adding an upstream
API key (TMDB, TVDB, Fanart.tv, the classic metadata sources). The
`configure()` seam itself is demonstrated above (it is how the
`greeting` arrives); the network rules this template cannot
demonstrate are stated here instead of being left to each cloner's
improvisation:

- **A secret has no place in the manifest.** `plugin.json` ships in
  your public archive and is the bytes the installer fetches; a
  `default` carrying a real key leaks it to every clone. Declare the
  key with `"secret": true` and `"default": null` — `required: true`
  is still fine: the host null-fills (see the Note in **Fork as a
  starter** step 2) — exactly the shape
  [`phlix-plugin-omdb`](https://github.com/detain/phlix-plugin-omdb)
  uses for its `api_key`.
- **`"secret": true` is the blessed config seam.** Only flagged keys
  are host-managed secrets: the admin API
  (`GET /api/v1/admin/plugins/{name}`) renders their stored values
  masked (`***` — `Phlix\Plugins\SettingsMasker` server-side), and
  the configure-form save keeps the stored secret when the UI
  round-trips the mask sentinel unchanged. A key declared *without*
  the flag round-trips visibly through admin surfaces — the flag,
  not the key's name, is what makes a setting a secret.
- **Read keys only through `configure()`.**
  `Phlix\Shared\Plugin\ConfigurableInterface::configure(array $settings)`
  is the loader's "ONLY channel" for settings delivery — the verbatim
  quote and the `phlix-server` file it comes from are stated once
  under **What it does → Settings delivery** above, and not repeated
  here. Stash it in a private property; never write the whole settings
  array — or any one secret value — into a log line.
- **Never let a raw secret reach an output surface**, including
  strings you return as `title` and URLs you print on failure. When
  the upstream demands the key in a query string, redact it on every
  log/exception surface — `OmdbApi::MASKED_APIKEY` +
  `redactSecrets()` in `phlix-plugin-omdb` are the reference.

## Logging

The template's diagnostic route is PSR-3, and forks copy the route, not
just the message text — so `psr/log` is a declared `require` in
`composer.json` and `error_log` appears nowhere under `src/`
(`test_src_carries_no_error_log_call()` pins that as a source scan).
The shape, in the order the host drives it:

- The class holds a `private LoggerInterface $logger` that starts life
  as a `Psr\Log\NullLogger`, so a bare `new HelloMetadataProvider()`
  answers every call and emits nothing. Silence is the default, not an
  accident of a missing argument.
- The optional `?LoggerInterface $logger` constructor parameter is the
  test seam. PHP-DI skips optional parameters when it autowires, so on
  the load path this parameter stays at its `null` default — the
  host's logger does not arrive through the constructor.
- `onEnable(ContainerInterface $container)` is where the host's logger
  arrives: it pulls `LoggerInterface::class` from the container, wrapped
  in `catch (\Throwable)` so a sparse container degrades instead of
  throwing (the loader turns any throw out of `onEnable()` into a
  failed enable — a missing diagnostic sink is not a reason to fail
  one), and `instanceof`-checks what came back before installing it.
  The pull runs only while the property is still a `NullLogger`, so a
  logger injected through the constructor survives enablement. This is
  the `phlix-plugin-trakt` / `phlix-plugin-omdb` idiom.
- Levels are part of the contract. The reference plugin logs the absent
  `greeting` key at `debug` (first enable before any save is normal,
  and an operator filtering the server log at `warning` should not see
  it) and an unusable value at `warning`. A diagnostic that should not
  reach an operator's error view has no business being an error.
- The loader calls `configure()` **before** `onEnable()`, so the very
  first settings diagnostics ride the constructor logger (or the
  `NullLogger`) and only later deliveries reach the host's log. That is
  a documented consequence of the ordering ceremony, not a bug to fix;
  a fork that must log its first settings pass at full fidelity injects
  the logger through the constructor.
- Message and context carry the setting key and `get_debug_type()` of
  the received value — never the value itself. The secrets rule that
  makes this binding is under **Settings & secrets** above, and the
  suite's privacy pin enforces it against every unusable dataset value.

## Outbound calls

`HelloMetadataProvider` never touches the network; your replacement
probably will. The estate posture to copy (the *estate*: Phlix's family of official
`detain/phlix-plugin-*` repos) — demonstrated by the live metadata
plugins, not by this demo:

- **Never block the worker — the contract's non-blocking law comes first.**
  `Phlix\Shared\Metadata\MetadataSourceInterface` (in
  `vendor/detain/phlix-shared/src/Metadata/MetadataSourceInterface.php`)
  says it in its own words: implementations must be non-blocking in a
  resident-memory (Workerman) host — "any network I/O these methods
  perform has to be async/cooperative (coroutine + an async HTTP client,
  or a runtime hook). Do not `sleep()` or issue blocking socket reads on
  the worker thread." So every upstream call you make from `search()`,
  `getDetails()` or `getImages()` is driven by the host's event loop:
  `Workerman\Http\Client` used asynchronously (callback/promise or
  coroutine), or — for an upstream that can only be reached through
  blocking I/O — a pooled worker kept off the request path. This is
  load-bearing, not stylistic: the host consults sources serially per
  item (see the call budget below) and your plugin shares that worker
  with every other item, source and plugin in the process, so one
  blocking call is paid once per item × source. **A timeout does not
  satisfy this law**: a timeout-bounded blocking call still parks the
  worker for the whole timeout — the bound limits the damage, it does not
  remove it.

  - **Explicit timeout, TLS verification enabled — the floor beneath the
    async law, never a substitute for it.** Use the HTTP client the host
    runtime already carries — `Workerman\Http\Client`, constructed with
    `'timeout' => …` (`OmdbApi::HTTP_TIMEOUT_SEC` flows through as exactly
    that option) — and never *silently* disable certificate verification.
    `phlix-plugin-omdb` defaults verification enabled and exposes
    `use_ssl_verification` as a deliberate advanced opt-out that logs a
    warning once when disabled; its HTTPS-only gate holds on every
    transport, including its bounded cURL backstop, either way.

  - **Never reach for `file_get_contents()` or a raw socket without a
    timeout** — a blocking call with no bound can stall the worker process
    your plugin shares with the host, and a bounded blocking call stalls
    it too, which is the law above.
- **https, with no runtime exception.** The installer is HTTPS-only
  (see **Install** above); mirroring that gate in your own
  calls costs nothing: pin an `https://` base URL as a constant
  (`OmdbApi::API_BASE`).
- **Bound your own retries.** `OmdbApi::enforceRateLimit()` shows a
  plugin staying inside its upstream's contract; retry storms are
  the plugin's problem, not the provider's burden.
- **Honour `Retry-After` on 429 — with bounds both ways.**
  `phlix-plugin-anilist`'s `HttpClient` obeys the header but raises
  short values to a floor (`MIN_RETRY_AFTER_SEC = 1.0` — a 429 that
  asks for a zero-delay retry must never produce one) and caps the
  automatic retries; `phlix-plugin-myanimelist` clamps the header to
  `MAX_RETRY_AFTER_SEC = 300.0`; `phlix-plugin-lastfm` clamps at
  `MAX_RETRY_AFTER_SECONDS = 3600`, because a literal
  `Retry-After: 31536000` would otherwise park a queued scrobble for
  a year. Trust the header's direction, clamp its magnitude.
- **Identify yourself: send a descriptive `User-Agent`.** Six plugins
  stamp one deliberately — `phlix-plugin-trakt` sends
  `phlix/trakt (+https://github.com/detain/phlix-plugin-trakt)` on
  every request, `phlix-plugin-anilist` stamps its `USER_AGENT`
  constant likewise, `phlix-plugin-myanimelist` carries the plugin
  version in it, `phlix-plugin-opensubtitles`' API terms *require* a
  contact identity in the UA, `phlix-plugin-lastfm` stamps the same
  `phlix/<name> (+URL)` idiom (its URL points at the `phlix-server`
  repo — a nit, but still a stamp), and `phlix-plugin-musicbrainz`
  treats it as config: a `DEFAULT_USER_AGENT` constant surfaced as a
  `user_agent` plugin setting — MusicBrainz policy requires a
  descriptive contact UA — sanitized at the settings boundary before
  any request. `phlix-plugin-omdb` is the sole exception: it rides
  the vendor default — not the part to copy. An anonymous UA gets
  your plugin rate-limited or blocked on some other tenant's
  misbehavior, with no way for the provider to reach you.
- **Defensive decoding must surface contract drift, not normalize it
  to empty.** When an upstream renames a field or reshapes its
  envelope, a decoder that coerces the surprise into `[]` hides the
  break forever: the host reads an empty result as a legitimate miss
  and moves on (`PluginSourceConsultation.php:90`/`:100`), so the
  outage never becomes visible. `phlix-plugin-musicbrainz`'s
  `HttpResponse` names the cost of silence — it once dropped `ETag`
  and `Retry-After` headers, and it now classifies 429/503
  explicitly as rate-limit ("the caller must back off"). Throw on a
  shape you did not contract for: the consult loop isolates a
  throwing source with one warning and consults the next one — loud
  is recoverable, silent-empty is not.
- **Keep "error" and "no match" distinct.** `[]` from `search()` or
  `getDetails()` means *this provider has nothing for this item* —
  the contract-legal empty map this demo itself returns. A transport
  failure, a 5xx, or rate-limit exhaustion means *unknown*, and it
  must reach the host as a throw: `PluginSourceConsultation::consult()`
  catches per source (full path cited under the call budget below),
  logs one warning, and lets
  the next source answer. `phlix-plugin-lastfm`'s `LastfmOutcome` is
  the granular shape — transient failures (transport drops, 429,
  5xx) are typed apart from terminal ones. Returning `[]` on error
  teaches the host your catalog is empty when the network is down.
- **Separate sandbox and production endpoints explicitly.** Where an
  upstream offers a sandbox host, name both base URLs as constants
  (`https://`, per the **https** bullet above), switch only through an explicit
  setting, never fall back between them silently, and never send
  production credentials to a sandbox host or sandbox ones to
  production. As of 2026-12-23 no live estate plugin needs a sandbox
  — this leg exists for the fork whose API has one.
- **Prefer header auth over query-string auth.** When the upstream
  accepts it, ride a header — `phlix-plugin-opensubtitles` sends
  `Authorization: Bearer <session token>`, as do the OAuth plugins.
  A key in the query string leaks into every URL surface:
  `phlix-plugin-omdb`'s `apikey` rides the query
  (`http_build_query` in `OmdbApi`), and that is precisely why it
  must ship `MASKED_APIKEY` + `redactSecrets()` to scrub the key out
  of every log line and exception. If your API allows only query
  keys, copy omdb's redaction discipline *before* writing the first
  `http_build_query`.
- **`workerman/http-client` belongs in `require-dev`, not `require`.**
  The host runtime already carries Workerman, so the client is a
  build-time symbol, not a shipped dependency: `phlix-plugin-omdb`
  declares `workerman/http-client` *and* `workerman/workerman` under
  `require-dev`, which is what lets `composer phpstan` (level 9; the
  exact corpus this repo analyzes is stated once in `AGENTS.md`,
  §Static analysis) resolve `Workerman\Http\Client` without your plugin
  shipping its own copy of the host's event loop. Copy omdb's placement,
  not every sibling's: `phlix-plugin-lastfm` carries
  `workerman/http-client` (`^3.1`) and `workerman/mysql` (`^1.0`) under
  `require` instead — read from its own `composer.json`, measured
  2026-12-23 — so it is the shipped-copy shape this law argues against,
  a counter-example rather than corroboration.

**The call budget — the host calls you per item, per source, on live
paths.** One `search()` plus one `getDetails()` is the *minimum* per
source: `PluginSourceConsultation::consult()`
(`phlix-server/src/Media/Metadata/Resolution/PluginSourceConsultation.php:82-115`)
walks `orderedSources()` (`:133-150`), which runs the
`metadata.provider_priority` list first and then continues through
**every remaining registered source** of the item's media type —
priority orders, enable admits: a registered+enabled source is
consulted even when no priority list names it.
Those consults ride the resolution and match paths —
`MovieMetadataResolver`/`SeriesMetadataResolver`, the once-per-item
`PluginMetadataEnricher`, and matching driven from the HTTP
controllers — so a browser action can fan out behind you. Your real
budget is therefore *items × sources × calls-per-source*, and the
only cushion is `MetadataManager`'s `hasRecentMetadata()` freshness
gate (`Phlix\Media\Metadata\MetadataManager::hasRecentMetadata()`,
consulted by `::tryProvider()` —
`metadata.cache_ttl_hours`, shipped default 24 hours) — and a forced
refresh (`$force`) bypasses even that. Budget every upstream call
like a rate-limited API must survive a whole-library pass, not just
one detail page. Result volume rides the same budget: the host's
auto-match path takes the first hit per source, so return only top-K
candidates from `search()` — every extra row is fetch/serialize cost
the host discards.

**Caching for resident workers.** The cushion named above is the host's,
not yours. `MetadataManager::hasRecentMetadata()` skips a re-fetch of an
item whose `metadata_refreshed_at` stamp is inside the live
`metadata.cache_ttl_hours` window — a value owned by `MetadataCachePolicy`
(shipped default 24 hours, clamped 1..8760, re-read from the settings
store at every check so an operator's change lands without a restart) —
and a forced refresh (`$force`) bypasses even that. What it gates is the
stored per-item payload on the built-in provider path. The plugin leg
does not ride it: `PluginSourceConsultation::consult()` drives `search()`
and then `getDetails()` live on every consult (`:90`, `:100`), and
`getImages()` is the third contract leg a real fork normally answers from
the same upstream fetch. So the same title consulted twice in one pass is
two upstream round-trips unless *you* memoize — reuse is the cheap half
of the budget, and one upstream call can feed all three legs.

Memoize, but bound it. Phlix runs as a resident-memory Workerman process
(the HTTP pool alone defaults to 14 workers) and your plugin instance
lives as long as the worker does: `PluginLoader` hands it to
`SourceRegistry` on enable and only lets go on disable. A bare
`private array $cache = []` therefore never dies — it grows with every
distinct query the library has ever asked, and worker RSS climbs until
the process is killed. The safe shape is a TTL *and* a hard entry cap:

```php
private const CACHE_TTL_SEC = 3600.0;

private const CACHE_MAX_ENTRIES = 512;

/** @var array<string, array{0: array<string, mixed>, 1: float}> key => [payload, fetchedAt] */
private array $cache = [];

/**
 * @param callable(): array<string, mixed> $fetch The upstream leg.
 *
 * @return array<string, mixed>
 */
private function cached(string $key, callable $fetch): array
{
    $now = microtime(true);
    $hit = $this->cache[$key] ?? null;

    if ($hit !== null && $now - $hit[1] < self::CACHE_TTL_SEC) {
        // LRU touch: PHP arrays preserve insertion order, so re-inserting
        // the hit moves it to the back and the front stays least-recently-used.
        unset($this->cache[$key]);
        $this->cache[$key] = $hit;

        return $hit[0];
    }

    unset($this->cache[$key]); // expired: drop it before refetching.

    $payload = $fetch();
    $this->cache[$key] = [$payload, $now];

    if (count($this->cache) > self::CACHE_MAX_ENTRIES) {
        $oldest = array_key_first($this->cache);
        if ($oldest !== null) {
            unset($this->cache[$oldest]);
        }
    }

    return $payload;
}
```

Both numbers are load-bearing, and they fail differently. Drop the TTL
and the cache silently defeats the operator's freshness policy — a URL
fetched once is served forever, which is a provider that never changes.
Drop the cap and the map becomes the leak this section is about. Size
your TTL *below* the host's 24-hour default so plugin memory is never the
reason an item looks stale, key on the upstream identity (a hash of the
request URL, as `phlix-plugin-myanimelist`'s `MyanimelistTransport`
does — `CACHE_TTL_SEC` 3600, `CACHE_MAX_ENTRIES` 512, plus a per-entry
byte cap and a short negative cache for 404s) rather than on a raw user
string, and release the map in `onDisable()` so an enable → disable
cycle leaves the worker exactly as it found it — the same symmetry the
host's own `SourceRegistry` is written to.

Bounded caching does not retire the top-K rule above: it makes a wide
`search()` response cheap to *rebuild*, never cheap to build, and the
first consult of a pass still pays full price for every row you return.

## Events

The host dispatches PSR-14 events (`psr/event-dispatcher`; in
`phlix-server`, `Phlix\Common\Events\ListenerRegistry` is the
subscribe facade and `EventDispatcherFactory` builds the dispatcher
from it). The producers are real runtime moments: playback
transitions (`Phlix\Session\PlaybackController::dispatchPlaybackStarted()`
dispatches `PlaybackStarted`, and `::dispatchPlaybackPaused()`,
`::dispatchPlaybackResumed()` and `::dispatchPlaybackStopped()` the
pause/resume/stop counterparts), library scans
(`Phlix\Media\Library\MediaScanner::dispatchScanStarted()` emits
`LibraryScanStarted` and `::dispatchMediaItemAdded()` emits
`MediaItemAdded`), and user sessions
(`Phlix\Auth\AuthManager::dispatchUserLoggedIn()` emits
`UserLoggedIn`). The shared event classes ride three manifest alias
families — `phlix.playback.*`, `phlix.library.*`, `phlix.user.*` —
translated by `Phlix\Shared\Plugin\EventNameMap` in
`detain/phlix-shared`.

A provider subscribes through the lifecycle contract: the loader
calls `subscribedEvents()` once `onEnable()` has returned, and
attaches every `event FQCN => handler` pair to the registry, where a
handler is either a method name on the entry instance (the loader
binds it as `[$instance, $method]` — `PluginLoader::resolveCallable`)
or any PHP callable. The pair a listening fork would add — the
subscription and the handler it names, PSR-12 braces and all:

```php
public function subscribedEvents(): array
{
    return [\Phlix\Shared\Events\Library\MediaItemAdded::class => 'onMediaItemAdded'];
}

public function onMediaItemAdded(\Phlix\Shared\Events\Library\MediaItemAdded $event): void
{
    // $event carries mediaItemId, libraryId, path and type.
}
```

This reference class subscribes to none — deliberately.
`subscribedEvents()` returns `[]` (pinned by
`test_subscribed_events_is_empty`) and `plugin.json` declares
`events: []` to match; `tests/ManifestContractTest.php` pins the two
sets equal once the subscription side is canonicalized through
`EventNameMap::toAlias()`, so an entry class that starts listening
without updating its manifest reddens the build. The reason the reference can stay
silent is that a metadata provider never needs the dispatcher to be
reached: the host consults the triad by direct call
(`PluginSourceConsultation` — see **The call budget** above), and no
event is required to answer one. Listeners are for the moments the
triad cannot see — invalidating your own caches on
`phlix.library.item.updated`, mirroring session state on
`phlix.user.*` — and the fail-fast law tying manifest aliases to
`subscribedEvents()` is stated under **Fork as a starter** step 2.

## Fork as a starter

This repository is intentionally small (one PHP class, three test files
plus a bootstrap) so you can copy it as the seed for your own plugin:

**Namespace law for new plugins** — owner ruling 2026-12-27, recorded as
`go` for `phlix-plugin-example::S-example-026`. A new plugin roots its
code at the **flat two-segment prefix** `Phlix\Plugin<NsSuffix>\` —
StudlyCase of your slug, so `phlix-plugin-tmdb` becomes
`Phlix\PluginTmdb\` — with `Phlix\PluginTmdb\Tests\` over `tests/`, and
names its entry class for its role (`TmdbMetadataProvider`, not
`TmdbPlugin`). Steps 2–5 below rewrite that root in lockstep. The
three-segment `Phlix\Plugins\<Category>\<Name>\` root (anilist,
lastfm, omdb, trakt), the `Phlix\Plugin\<Name>\` root (musicbrainz),
and the `<Name>Plugin` entry class that predates them, are
**grandfathered**: the five older siblings keep their shape, nothing
migrates, and no new package starts there. Census
measured on the estate checkouts 2026-12-28: 15 of the 20 published
plugin roots are already two-segment — 12 of those omit the `Plugin`
prefix (`Phlix\Jade\`, `Phlix\Anidb\`), which the law asks a *new* root
not to copy, because a prefix-less root is hard to tell apart from the
server's own `Phlix\Plugins\` tree at a glance. Nothing enforces any of
this host-side: `PluginLoader::enable()` instantiates whatever FQCN
`plugin.json` `entry` names, once `class_exists()` proves the autoloader
resolves it — so the root is a documentation convention, and this is the
one it keeps.

1. **Fork** or `git clone` this repo, then rename the new directory.
2. Edit **`plugin.json`** — pick a new `name` (must start with
   `phlix-plugin-`), set `version`, change `entry` to your FQCN, and
   set `phlix_min_server_version` to an honest floor: the oldest Phlix
   server release that carries every feature your code relies on.
   Derive it from the server's history instead of guessing — in a
   checkout of
   [`phlix-server`](https://github.com/detain/phlix-server), run
   `git describe --contains <feature-sha>` for the commit that
   introduced each seam you use, and keep the oldest tag any of them
   returns. This template's own two load-bearing seams — typed
   metadata-source registration through `SourceRegistry` (`63c5666a`)
   and settings delivery on enable via `ConfigurableInterface::configure()`
   (`de6ce093`) — both land inside `v1.2.0`, and that derivation — not
   anyone else's manifest — is why this repo declares `1.2.0`.
   Siblings are an illustration of how far apart floors travel, never
   the anchor: as of 2026-12-23 `phlix-plugin-anilist` declares the
   same `1.2.0` while `phlix-plugin-trakt` has moved to `1.2.4`. Do not
   conflate that floor with the shared-pin era: the version constraint
   on `detain/phlix-shared` lives only in this repo's `composer.json`
   (AGENTS.md names it the single source of truth, so it is not
   restated here) and covers the *build-time* contracts —
   `MetadataSourceInterface` exists in shared since v0.15.0 and
   `ConfigurableInterface` since v0.18.0, both far below the pin this
   repo ships today (see `composer.json`) — while `phlix_min_server_version`
   speaks about the *running* server: a plugin compiled against a recent
   shared may only claim an older floor if the server-side seams it calls
   were actually shipped there. The `events` aliases you may declare there
   are **validation metadata**: the host's fail-fast check validates
   each alias against `Phlix\Shared\Plugin\EventNameMap`'s real families
   (`phlix.playback.*`, `phlix.library.*`, `phlix.user.*` — there is
   no `phlix.auth.*` family); what actually subscribes your listeners
   is your entry class's `subscribedEvents()`. The manifest schema is
   the JSON Schema bundled in
   [`detain/phlix-shared/schemas/manifest.schema.json`](https://github.com/detain/phlix-shared/blob/master/schemas/manifest.schema.json);
   the key-by-key guide is
   [`docs/plugins/manifest.md`](https://github.com/detain/phlix-docs/blob/master/docs/plugins/manifest.md).

   > **Note:** If you declare a setting `required:true`, give it a `default`
   > or the host will null-fill it — see
   > [`docs/plugins/manifest.md`](https://github.com/detain/phlix-docs/blob/master/docs/plugins/manifest.md).
   > Settings only ever reach your instance through
   > `ConfigurableInterface::configure()`.
3. Edit **`composer.json`** — rewrite every field that carries the
   template's identity, not just the package name: `name`,
   `description`, `keywords`, `homepage`, and **both** PSR-4 maps —
   `autoload.psr-4` *and* `autoload-dev.psr-4`. The dev map is the one
   a forker forgets, and forgetting it is silent: this layout loads
   tests by path, so nothing reddens, and the fork ships a package
   whose autoloader resolves a namespace it no longer defines. Verify
   with `grep -R "PluginExample" composer.json` (empty). Then
   regenerate the map with `composer dump-autoload` — the PSR-4 prefix
   changed underneath an already-installed `vendor/`, and skipping it
   yields `Class "..." not found` the first time you run the suite. The
   `repositories` entry (a `vcs` source for `detain/phlix-shared`)
   exists only because that package is fetched from GitHub; drop it, or
   replace it with your own source, once you resolve `phlix-shared`
   from Packagist.
4. Rewrite **`src/HelloMetadataProvider.php`** with your own
   implementation, keeping `onEnable()` cheap and doing the heavy work
   behind the contract methods. That heavy work must be loop-safe in the
   sense `MetadataSourceInterface` states as law: the host is a
   resident-memory Workerman process, so any network I/O those methods
   perform has to be async/cooperative (coroutine + an async HTTP
   client, or a runtime hook) — never `sleep()` or a blocking socket
   read on the worker thread. A timeout is the floor under that
   requirement, not a way to meet it: a bounded blocking call still
   parks the worker for the whole timeout. The host calls those contract
   methods per item, per source, on the request path — see the call
   budget under **Outbound calls** — so
   budget every upstream call like it fires inside a scan you do not
   control. The reference class already implements
   the interfaces your manifest `type` is consulted through (metadata
   providers: `MetadataSourceInterface`, settings via
   `ConfigurableInterface`) — keep the interfaces and replace their
   bodies with real upstream calls. The didactic `lookup()` helper is
   the one piece you may drop: the host never calls it, so a fork
   that keeps only that shape installs and enables but is never
   consulted. Edit the
   `SOURCE_NAME` constant (`'example'`) alongside any class rename:
   `sourceName()` returns it, and it is the slug the host keys your
   source on in `metadata.provider_priority`. If the new class needs
   an API key or calls an upstream service, follow
   **Settings & secrets** and **Outbound calls**
   above — do not improvise key handling.
5. Replace the tests in **`tests/`** to match — but **keep**
   `tests/SecurityAuditCheckTest.php`, `scripts/security-audit-check.php`
   and the `composer-audit` job in `.github/workflows/test.yml`. Those
   three are the estate's whole-lock audit gate, and the guard test
   reddens your build if you neuter it. Three fork chores ride with it:
   - Regenerate the lock **before** you measure it: `composer update`
     (or delete `composer.lock` and `composer install`), then re-measure
     your own `composer.lock` and re-pin **both** floors in
     `scripts/security-audit-check.php` (`MIN_AUDITED_PACKAGES` and
     `MIN_AUDITED_DEV_PACKAGES`), updating the guard test's restated
     copies (`MIN_PACKAGES`/`MIN_DEV_PACKAGES` in
     `tests/SecurityAuditCheckTest.php`) in the same commit — the values
     here are measured on this repo's lock, and
     `testFloorsMatchTheScript()` reddens when the two copies disagree.
     A bare `composer install` resolves the *checked-in* lock, so
     measuring after it re-pins the template's dependency graph and
     calls the numbers yours; Composer's content-hash staleness warning
     is a notice, not a stop, so do not wait to be told. Then commit the
     regenerated `composer.lock` alongside the re-pinned floors: CI runs
     a plain `composer install`, which resolves the *committed* lock, so
     a lock you measured but never shipped leaves your floors pinned to
     a graph CI never audits.
   - Mint a fresh lane token. `tests/SecurityAuditCheckTest.php` carries
     `S440EXAMPLEGUARDW3Q5` — this repo's identity in the
     estate-wide gate census — in **three** places: the `Lane token:`
     line of the class docblock, the `LANE_TOKEN` constant in the test,
     and the `const LANE_TOKEN` in `scripts/security-audit-check.php`
     (the census greps the shipped gate, so the script carries the
     identity too; `testThisIsTheS440GateSuite()` reads the constant and
     enforces the mint rather than holding a fourth literal). Keep the
     file and its self-asserting test, but replace that token with one
     of your own in the same shape (`S440` + your uppercase slug +
     `GUARD` + a 4-character tail, e.g. `S440TMDBGUARDK7P2`, slug
     derived from your `plugin.json` `name` exactly as the test derives
     it) in all three sites, and verify with
     `grep -R "S440EXAMPLEGUARDW3Q5" tests/ scripts/` (empty) — the
     docblock line is the site a two-place rewrite leaves behind, and
     the token is kept in three places precisely so it stays greppable
     identity. The suite enforces the mint: the token's shape, its slug
     segment against the one derived from YOUR `plugin.json`, and the
     script-side copy against the suite-side one are all pinned, so a
     fork that renamed its manifest but kept the example's token reddens
     its own first run. A fork that re-asserts the example's token from
     a different repo
     defeats the census that exists to prove each plugin's gate is live
     and distinct.
   - Delete `scripts/add-headers.php`, or re-parameterize its
     `@copyright` line with your own name before running it — as
     shipped it stamps this repo's author onto every file. The tool's
     idempotency law is executed, not asserted:
     `tests/AddHeadersIdempotencyTest.php` runs the script twice on a
     /tmp copy and demands an empty diff, valid single-period headers,
     and a non-zero exit naming the path when a write is refused. If
     you keep the script and re-parameterize the author, update the
     copyright string pinned in that test's `COPYRIGHT_LINE` constant
     too, or your own first run reddens your own suite.
6. Publish so the install flow can fetch you: a direct-200 archive
   URL (or a stub `plugin.json` carrying a `source` field that names
   one), plus a catalog pin for remote sources — the loader's
   default-deny applies to every remote fetch regardless. On a server
   build that carries the vetted hop (**Install** above), a plain
   GitHub archive URL paste also installs, which covers dev-channel
   testing against your own repo.

The plugin developer guide has the full walkthrough, including the
lifecycle diagram and the manifest event alias table:

- [`docs/plugins/developer-guide.md`](https://github.com/detain/phlix-docs/blob/master/docs/plugins/developer-guide.md)
- [`docs/plugins/manifest.md`](https://github.com/detain/phlix-docs/blob/master/docs/plugins/manifest.md)
- [`docs/plugins/install-from-url.md`](https://github.com/detain/phlix-docs/blob/master/docs/plugins/install-from-url.md)
- [`docs/plugins/trusted-plugin-list.md`](https://github.com/detain/phlix-docs/blob/master/docs/plugins/trusted-plugin-list.md)

The dated caveat under **What it does** (2026-12-01) names the four
places where the developer-guide tour above lags this template.

## Requirements

- **PHP >= 8.3** — `composer.json` (`"php": ">=8.3"`) is where
  Composer enforces the floor; the CI matrix
  (`.github/workflows/test.yml`, the `phpunit` job's `php` values)
  declares it too, exercising 8.3, 8.4 and 8.5.
- **Composer** — pulls the build-time contracts
  (`detain/phlix-shared`) and the gate tooling (PHPUnit, PHPStan,
  PHPCS) that the section below runs.
- **A running Phlix server** — needed only to install and enable
  the plugin (see **Install**); `vendor/bin/phpunit` runs against
  the contracts alone, with no host process involved.

## Running the tests locally

```bash
composer install
vendor/bin/phpunit
composer phpstan
composer phpcs
php scripts/security-audit-check.php   # same security gate CI runs
```

`phpunit.xml` configures a Cobertura coverage report for the CI upload, so on
a host without a pcov or Xdebug extension the bare `vendor/bin/phpunit` exits
1 with "No code coverage driver available" — a runner warning, and
`failOnWarning="true"` makes it fatal. Skip coverage collection there:

```bash
vendor/bin/phpunit --no-coverage
```

## Contributing

Humans new to this repo start with
[`CONTRIBUTING.md`](CONTRIBUTING.md) — the entry doc that points at the
real gates (tests, static corpus, audit) and house conventions without
restating them. Agent-facing detail lives in `AGENTS.md` / `CLAUDE.md`.

## License

MIT — see [`LICENSE`](LICENSE).
