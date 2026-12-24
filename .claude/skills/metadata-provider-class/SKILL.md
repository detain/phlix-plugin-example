---
name: metadata-provider-class
description: Scaffolds a new Phlix lifecycle/metadata-provider class in src/ mirroring src/HelloMetadataProvider.php: declare(strict_types=1), final class, implements the shared trio Phlix\Shared\Plugin\LifecycleInterface (onEnable/onDisable/subscribedEvents), Phlix\Shared\Plugin\ConfigurableInterface (configure()), and Phlix\Shared\Metadata\MetadataSourceInterface (sourceName/supportedMediaTypes/search/getDetails/getImages), a default-scalar constructor parameter (not dependency injection — persisted settings arrive through configure() and the host container through onEnable()), and a path-gated lookup() that returns ['title' => ...] for a FIXTURE_PATH constant else [] as the didactic fixture arm getDetails() routes through. Use when the user says 'add a provider', 'new plugin class', 'implement lifecycle', 'scaffold a metadata provider', or creates a new .php file under src/. Do NOT use for editing plugin.json/composer.json (manifest work) or for writing PHPUnit tests under tests/.
paths:
  - src/**/*.php
---

# Metadata Provider Class

Scaffold a new Phlix lifecycle/metadata-provider PHP class under `src/`, consistent with the shape of `src/HelloMetadataProvider.php`. The skill additionally pre-wires the one extension point the minimal demo deliberately leaves empty — it retains the host container as a property, whereas the reference class's `onEnable()` is a no-op — and emits the `@copyright`/`@license` file header the reference file carries.

## Critical

- **Live contract namespace is `Phlix\Shared\Plugin\LifecycleInterface`** (from `detain/phlix-shared`, a hard dependency in `composer.json`). The runtime class MUST import and implement this exact FQCN. The legacy `Phlix\Plugins\Contract\LifecycleInterface` name was fully retired in `355c445`; the offline `dev-stubs/` contract stub was removed once `detain/phlix-shared` became a hard dependency and resolves from the Composer autoloader — do not reintroduce either.
- **`lookup()` is didactic — the host never calls it.** There is no plugin-entry `lookup()` call site anywhere in `phlix-server/src`. `PluginLoader::enable()` registers an entry instance into the metadata `SourceRegistry` only when it is `instanceof` `Phlix\Shared\Metadata\MetadataSourceInterface`, and it delivers configured settings only through `Phlix\Shared\Plugin\ConfigurableInterface::configure(array $settings)`. A class that mirrors only this demo's `lookup()` installs and enables but is never consulted — the exact failure the README warns about. A real provider implements `MetadataSourceInterface` (`sourceName()`, `supportedMediaTypes()`, `search()`, `getDetails()`, `getImages()`) and, when it needs configured keys, `ConfigurableInterface`.
- **Every `.php` file under `src/` starts with `<?php`, a blank line, a `@copyright`/`@license` file docblock, then `declare(strict_types=1);`** — matching `src/HelloMetadataProvider.php` and the block `scripts/add-headers.php` inserts. `declare(strict_types=1);` never precedes the header docblock.
- **Namespace is `Phlix\PluginExample\`** (PSR-4 → `src/`, per `composer.json`). One `final class` per file; the file name MUST equal the class name (e.g. `class TmdbMetadataProvider` → `src/TmdbMetadataProvider.php`).
- **`onEnable()` must stay cheap** — only stash the container. Do real work in the `MetadataSourceInterface` methods (`search()`/`getDetails()`/`getImages()`) or event listeners, never in `onEnable()`.
- Reference fixtures via a class constant (e.g. `self::FIXTURE_PATH`), never a hardcoded literal inside `lookup()`.
- **API keys come from the host's secret seam, never from code.** Declare them in `plugin.json` as `"secret": true` with `"default": null` and read them only via `ConfigurableInterface::configure()` — a key literal in `src/`, a real key as a manifest default, or a settings value written raw to a log all violate the README's **"Settings & secrets"** rules (`phlix-plugin-omdb` is the reference).
- **Any real upstream call must be non-blocking first: async/cooperative HTTP, then https, explicit timeout, TLS verification enabled.** `MetadataSourceInterface` states it as law — the host is a resident-memory Workerman process, so network I/O in `search()`/`getDetails()`/`getImages()` has to be async/cooperative (coroutine + an async HTTP client, or a runtime hook); never `sleep()` or a blocking socket read on the worker thread. Reach for `Workerman\Http\Client` used asynchronously, and construct it with `'timeout'` — a timeout is the floor under the async requirement, never a substitute for it, since a bounded blocking call still parks the worker for the whole timeout. Also redact key-bearing URLs/errors before logging — see README **"Outbound calls"**.
- **Any in-memory memoization MUST be bounded — TTL plus a hard entry cap.** Phlix runs as a resident-memory Workerman process and the entry instance lives as long as the worker, so a bare `private array $cache = []` is a leak: it grows with every distinct query and never dies. And do not assume the host caches for you: its `metadata.cache_ttl_hours` freshness gate covers the stored payload on the built-in provider path, while the plugin leg (`PluginSourceConsultation::consult()`) re-drives `search()`/`getDetails()` live on every consult. See **Caching for resident workers** below and the README section of the same name.
- Do NOT edit `plugin.json`, `composer.json`, or write tests as part of this skill — those are separate tasks.

## Instructions

1. **Pick the class name and file path.** Class is PascalCase ending in `MetadataProvider` (e.g. `TmdbMetadataProvider`). File is `src/<ClassName>.php`. Verify no file already exists at that path before proceeding: `ls src/<ClassName>.php` must return "No such file".

2. **Write the file header.** Exactly these first lines — the `@copyright`/`@license` docblock sits between `<?php` and `declare(strict_types=1);`, matching `src/HelloMetadataProvider.php` and the block `scripts/add-headers.php` inserts. Replace the summary line with a one-liner describing YOUR new provider (per the **fork-as-starter** skill's header) — the reference plugin's own description must never ship inside a scaffolded class:
   ```php
   <?php

   /**
    * <One-line summary of the new provider>.
    *
    * @copyright <year> <Your Name> <you@example.com>
    * @license   MIT
    */

   declare(strict_types=1);

   namespace Phlix\PluginExample;

   use Phlix\Shared\Metadata\MetadataSourceInterface;
   use Phlix\Shared\Plugin\ConfigurableInterface;
   use Phlix\Shared\Plugin\LifecycleInterface;
   use Psr\Container\ContainerInterface;
   ```
   Verify the namespace line reads `Phlix\PluginExample` (no trailing segment) and that all four `use` imports — the shared trio plus `ContainerInterface` — are present before proceeding to Step 3.

3. **Declare the final class implementing the shared trio.** Uses the imports from Step 2:
   ```php
   final class <ClassName> implements LifecycleInterface, MetadataSourceInterface, ConfigurableInterface
   {
   ```
   Verify the keyword is `final` and the class implements all three imported short names: `LifecycleInterface` (resolving to `Phlix\Shared\Plugin\LifecycleInterface`), `MetadataSourceInterface` (resolving to `Phlix\Shared\Metadata\MetadataSourceInterface`), and `ConfigurableInterface` (resolving to `Phlix\Shared\Plugin\ConfigurableInterface`). This is the shape the host's `PluginLoader` actually consults — a class that lists only `LifecycleInterface` installs and enables but is never consulted (see the Critical block above).

4. **Add constants and properties** in this order — public fixture path, fixture id, source slug, private default, configurable value, nullable container:
   ```php
       public const FIXTURE_PATH = '/test/<name>.mkv';

       public const FIXTURE_ID = '<name>';

       public const SOURCE_NAME = '<provider-slug>';

       private const DEFAULT_GREETING = 'Hello, World';

       private string $greeting;

       private ?ContainerInterface $container = null;
   ```
   Replace `$greeting`/`DEFAULT_GREETING` with the field your provider actually returns. `SOURCE_NAME` is the stable slug the host keys your source on in `metadata.provider_priority` lists — persisted ordering data, so pick it once and never rename it after release. Keep the `?ContainerInterface $container = null;` line — it is the documented extension point.

5. **Add the constructor taking the greeting default as a plain scalar parameter** — a test-override convenience, not dependency injection (the reference proves it at `HelloMetadataProvider::__construct()`: `__construct(string $greeting = self::DEFAULT_GREETING)`):
   ```php
       public function __construct(string $greeting = self::DEFAULT_GREETING)
       {
           $this->greeting = $greeting;
       }
   ```
   This uses the `DEFAULT_GREETING` constant from Step 4. The host never injects through the constructor: it builds the instance with the manifest default, then delivers the real seams — persisted settings arrive only through `configure(array $settings)` (Step 6, called by `PluginLoader` after construction, the reference's own settings seam at `HelloMetadataProvider::configure()`), and the host container arrives only through `onEnable(ContainerInterface $container)` (Step 6, the container-pull seam the reference leaves as a documented no-op at `HelloMetadataProvider::onEnable()`). Keep the parameter solely so tests can construct with an override without staging a settings map.

6. **Implement the settings seam and the three lifecycle hooks exactly.** `configure()` absorbs persisted settings; `onEnable()` only stashes the container; `onDisable()` releases it (symmetric); `subscribedEvents()` returns `[]` for direct-invocation providers:
   ```php
       /**
        * @param array<string, mixed> $settings Raw persisted settings map.
        */
       public function configure(array $settings): void
       {
           $greeting = $settings['greeting'] ?? null;

           if (is_string($greeting) && $greeting !== '') {
               $this->greeting = $greeting;
           }
       }

       public function onEnable(ContainerInterface $container): void
       {
           $this->container = $container;
       }

       public function onDisable(): void
       {
           $this->container = null;
       }

       /**
        * @return array<class-string, string|callable>
        */
       public function subscribedEvents(): array
       {
           return [];
       }
   ```
   Verify `configure(array $settings): void` matches `Phlix\Shared\Plugin\ConfigurableInterface` and the other three signatures match `Phlix\Shared\Plugin\LifecycleInterface` from `detain/phlix-shared` (return types `void`, `void`, `array`). Absorb what is usable, keep the last good value otherwise, and never abort enabling over operator-config noise. Only add real subscriptions if the provider listens for PSR-14 events; metadata providers normally return `[]`.

7. **Implement the `MetadataSourceInterface` methods over the path-gated `lookup()`.** The five contract methods are the entry points the host actually drives; `lookup()` stays as the didactic arm — early-return `[]` for any path that is not the fixture, then return the typed payload, with `getDetails()` routing the fixture id through it so the payload shape lives in exactly one place:
   ```php
       /**
        * @return non-empty-string Canonical source name.
        */
       public function sourceName(): string
       {
           return self::SOURCE_NAME;
       }

       /**
        * @return list<non-empty-string> Media-type slugs.
        */
       public function supportedMediaTypes(): array
       {
           return ['movie'];
       }

       /**
        * @param array<string, mixed> $options Optional hints (year/language).
        *
        * @return list<array{id: non-empty-string, title: string}>
        */
       public function search(string $query, array $options = []): array
       {
           if ($query !== self::FIXTURE_ID) {
               return [];
           }

           return [
               ['id' => self::FIXTURE_ID, 'title' => $this->greeting],
           ];
       }

       /**
        * @param array<string, mixed> $options Optional hints (language).
        *
        * @return array<string, mixed> Detailed metadata, or [] when unknown.
        */
       public function getDetails(string $externalId, array $options = []): array
       {
           if ($externalId !== self::FIXTURE_ID) {
               return [];
           }

           return $this->lookup(self::FIXTURE_PATH);
       }

       /**
        * @return array<string, list<array{url: non-empty-string, width?: int, height?: int}>>
        */
       public function getImages(string $externalId): array
       {
           return [];
       }

       /**
        * Didactic fixture helper — the host never calls it directly.
        *
        * @return array{title: string}|array{}
        */
       public function lookup(string $filePath): array
       {
           if ($filePath !== self::FIXTURE_PATH) {
               return [];
           }

           return [
               'title' => $this->greeting,
           ];
       }
   }
   ```
   These use `FIXTURE_PATH`/`FIXTURE_ID`/`SOURCE_NAME` from Step 4 and `$this->greeting` from Step 5; `supportedMediaTypes()` and `getImages()` carry the reference plugin's fixture-legal minimal answers (a source with no artwork returns `[]` — the contract-legal way to report "no images"), so the class is complete and autoloads exactly as written. Cross-check the five signatures against `Phlix\Shared\Metadata\MetadataSourceInterface` in `vendor/detain/phlix-shared/src/Metadata/MetadataSourceInterface.php` (`sourceName()`, `supportedMediaTypes()`, `search(string $query, array $options = [])`, `getDetails(string $externalId, array $options = [])`, `getImages(string $externalId)`). Remember the Critical warning above: the host never calls `lookup()`, so a real provider is **not** "the demo with a filled-in `lookup()` body" — it replaces the `search()`/`getDetails()`/`getImages()` bodies with real upstream work (parse the query, hit the API, return the merged array) while `lookup()` remains the helper `getDetails()` routes through. When you add that wiring, follow the README's **Settings & secrets** and **Outbound calls** rules: keys arrive only through `configure()` (Step 6 — never literals, never manifest defaults), calls are non-blocking — async/cooperative HTTP on the host's Workerman event loop (coroutine + an async client, or a pooled worker), never a blocking socket read on the worker thread — with https, an explicit timeout and TLS verification enabled as the floor beneath that requirement rather than a way to meet it, and no raw key ever reaches a log line or a returned string.

8. **Regenerate the autoloader and verify the class loads.** The class will not autoload until Composer's classmap knows about it:
   ```bash
   composer dump-autoload
   php -r "require 'vendor/autoload.php'; var_dump(class_exists('Phlix\\PluginExample\\<ClassName>'));"
   ```
   Expect `bool(true)`. Then run the suite to confirm nothing broke: `vendor/bin/phpunit`.

## Caching for resident workers

The host's `search()`→`getDetails()` consult leg is uncached per call: `PluginSourceConsultation::consult()` re-drives both live on every consult, and `getImages()` normally hits the same upstream again. The server's `metadata.cache_ttl_hours` freshness gate (`MetadataCachePolicy`, default 24h) protects the *stored per-item payload* on the built-in provider path — it is not your plugin's response cache, and a forced refresh bypasses it. So a scaffolded provider that re-fetches upstream on every consult pays full rate-limit cost per item, per source, per pass.

Reuse is the cheap half of the budget — but the worker is resident. Phlix runs under Workerman as a long-lived process and your entry instance lives inside it from `onEnable()` to `onDisable()`; an unbounded `private array $cache = []` keyed by query/URL grows with every distinct string the library has ever asked about and is never reclaimed until the process dies. That is a memory leak, not a cache. Bound it on both axes:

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

The TTL is what keeps the cache from freezing stale data (without it a URL fetched once answers forever, silently defeating the operator's freshness policy); the entry cap is what keeps it from leaking. Key on the upstream identity (e.g. `md5($url)`), size the TTL below the host's 24h default, and clear `$this->cache` in `onDisable()` so an enable → disable cycle leaves the worker as it found it. `phlix-plugin-myanimelist`'s `MyanimelistTransport` is the estate reference for this shape (TTL 3600s, 512-entry LRU cap, per-entry byte cap, short negative cache for 404s). Caching does not replace the README's top-K rule from the call budget: return only the few best `search()` candidates — a memoized wide response is cheap to rebuild, never cheap to build.

## Examples

**User says:** "Add a new metadata provider class for TMDB lookups."

**Actions taken:**

1. Chose `TmdbMetadataProvider` → `src/TmdbMetadataProvider.php`; confirmed it does not exist.
2. Wrote the header (`<?php`, then the `@copyright`/`@license` docblock, then `declare(strict_types=1);`), `namespace Phlix\PluginExample;`, and the `use` imports — `Phlix\Shared\Plugin\LifecycleInterface`, `Phlix\Shared\Metadata\MetadataSourceInterface`, `Phlix\Shared\Plugin\ConfigurableInterface`, and `Psr\Container\ContainerInterface`.
3. Declared `final class TmdbMetadataProvider implements LifecycleInterface, MetadataSourceInterface, ConfigurableInterface` — the interfaces the host actually consults, not only the lifecycle demo.
4. Added a private default and a configured-title field, a private API-key field, and `private ?ContainerInterface $container = null;` (the retained-container extension point).
5–7. Added the default-scalar constructor parameter (`$greeting` with a constant default — a test-override convenience, not dependency injection); the three lifecycle hooks (`onEnable()` stashes the container, `onDisable()` releases it, `subscribedEvents()` → `[]`); `configure(array $settings)` reading the API key from the secret seam; and the `MetadataSourceInterface` methods (`sourceName()`, `supportedMediaTypes()`, `search()`, `getDetails()`, `getImages()`) doing the real TMDB work asynchronously over https — non-blocking on the host's event loop, with the explicit timeout as the floor beneath that law, not a substitute for it.
8. Ran `composer dump-autoload` then `vendor/bin/phpunit`.

**Result:** `src/TmdbMetadataProvider.php` compiles, `class_exists()` returns `true`, and `vendor/bin/phpunit` stays green — and because the class satisfies `MetadataSourceInterface`, `PluginLoader::enable()` actually registers it into the metadata `SourceRegistry`. A clone that keeps only the demo's `lookup()` installs and enables but is never consulted.

## Common Issues

- **`PHP Fatal error: Interface "Phlix\Shared\Plugin\LifecycleInterface" not found`** — `detain/phlix-shared` is not installed. Fix: `composer install` (it is pulled from the VCS repo declared in `composer.json` `repositories`). Confirm with `ls vendor/detain/phlix-shared`. Do NOT "fix" this by importing a legacy `Phlix\Plugins\Contract\LifecycleInterface` — that name exists nowhere in this tree; the error simply means the package is missing.

- **`Class "Phlix\PluginExample\<ClassName>" not found` at runtime** — the autoloader classmap is stale or the file name does not match the class name. Fix: ensure `src/<ClassName>.php` matches `class <ClassName>` exactly (case-sensitive), then run `composer dump-autoload`.

- **`Declaration of <ClassName>::subscribedEvents() must be compatible with LifecycleInterface`** — your return type or signature drifted. The three methods must be exactly `onEnable(ContainerInterface $container): void`, `onDisable(): void`, `subscribedEvents(): array`. Cross-check against `Phlix\Shared\Plugin\LifecycleInterface` in `vendor/detain/phlix-shared/src/Plugin/LifecycleInterface.php`.

- **PHPUnit can't find the class but production can (or vice-versa)** — the class is not yet on the Composer autoload classmap. Run `composer dump-autoload`; the `Phlix\Shared\Plugin\LifecycleInterface` contract itself resolves from `detain/phlix-shared` (a hard dependency) via the autoloader that `tests/bootstrap.php` requires. There is no longer a local `dev-stubs/` fallback to keep in sync.

- **`strict_types` TypeError on `lookup()`** — a caller passed a non-string `$filePath`. Keep the `string $filePath` type hint; callers in the Phlix host always pass an absolute path string. Do not loosen the hint to `mixed`.