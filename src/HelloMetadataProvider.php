<?php

/**
 * Reference metadata-provider plugin for Phlix.
 *
 * @copyright 2026 Joe Huss <detain@interserver.net>
 * @license   MIT
 */

declare(strict_types=1);

namespace Phlix\PluginExample;

use Phlix\Shared\Metadata\MetadataSourceInterface;
use Phlix\Shared\Plugin\ConfigurableInterface;
use Phlix\Shared\Plugin\LifecycleInterface;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Reference metadata-provider plugin for Phlix.
 *
 * The smallest plugin that demonstrates the wiring a real host
 * consults. The class implements the three shared contracts published
 * in `detain/phlix-shared` that matter to a metadata provider:
 *
 * - `Phlix\Shared\Plugin\LifecycleInterface` — the instantiate/enable/
 *   disable contract the loader runs every plugin through.
 * - `Phlix\Shared\Plugin\ConfigurableInterface` — the persisted-
 *   settings channel; {@see self::configure()} is how the live
 *   `greeting` from the persisted store (seeded from the
 *   `plugin.json` default at install) reaches the instance.
 * - `Phlix\Shared\Metadata\MetadataSourceInterface` — the metadata
 *   triad {@see self::search()} → {@see self::getDetails()} /
 *   {@see self::getImages()} that the host pipeline drives, plus the
 *   identity pair {@see self::sourceName()} /
 *   {@see self::supportedMediaTypes()}.
 *
 * ## How the host consults this class
 *
 * The server-side loader `Phlix\Plugins\PluginLoader` (in
 * `detain/phlix-server`) builds the entry instance through the host
 * PSR-11 container, calls {@see self::configure()} with the persisted
 * settings, runs {@see self::onEnable()}, and — because the instance is
 * `instanceof MetadataSourceInterface` — registers it into the metadata
 * `SourceRegistry` (`Phlix\Media\Metadata\Resolution\SourceRegistry`).
 * A plugin that omits the source interface installs and enables but is
 * never consulted.
 *
 * ## lookup() is didactic — the host never calls it
 *
 * {@see self::lookup()} is the demo fixture helper this class started
 * life as; no plugin-entry `lookup()` call site exists in the host.
 * Production wiring goes through the `MetadataSourceInterface` methods
 * above — {@see self::getDetails()} literally routes the fixture id
 * through this helper. Forkers replace the triad bodies with real
 * metadata lookups against TMDB, TVDB, Fanart.tv, or any other source;
 * a fork that replaces only `lookup()` installs and enables but is
 * never consulted.
 *
 * ## Lifecycle notes
 *
 * - {@see onEnable()} does the minimum the contract asks of a resident
 *   worker: it pulls the host logger once (see **Logging** below) and
 *   otherwise returns. It does not retain the container; real plugins
 *   that need more host services should store it as a property.
 * - {@see subscribedEvents()} returns an empty array; this plugin does
 *   not listen for PSR-14 events. A real metadata provider can leave
 *   this empty too — the host consult path
 *   (`Phlix\Media\Metadata\Resolution\PluginSourceConsultation::consult()`)
 *   invokes providers directly rather than via the PSR-14 dispatcher.
 *
 * ## Logging
 *
 * Diagnostics go through PSR-3 (`Psr\Log\LoggerInterface`), never the
 * `error_log` builtin: the class holds a logger property that is a
 * {@see NullLogger} until a real one arrives, so a bare
 * `new HelloMetadataProvider()` is silent and total. Two seams fill it,
 * in the order the host drives them:
 *
 * - the optional `?LoggerInterface $logger` constructor parameter —
 *   the test seam, and the one PHP-DI leaves at its `null` default
 *   because autowiring skips optional parameters;
 * - {@see onEnable()}, which pulls `LoggerInterface::class` from the
 *   host container through the documented idiom: the container `get()`
 *   is wrapped in a `catch (\Throwable)` (a sparse container degrades,
 *   it never throws), the returned value is `instanceof`-checked, and
 *   anything else keeps the {@see NullLogger}. The pull only runs while
 *   the property is still a NullLogger, so a logger handed to the
 *   constructor survives enablement.
 *
 * Levels are part of the contract, not decoration: the absent-key
 * diagnostic is `debug` (first enable before any save is normal) and
 * the unusable-value diagnostic is `warning` — an operator running the
 * server at `warning` sees the drops that matter and not the routine
 * absence line. Both messages keep the {@see SOURCE_NAME} prefix and
 * carry the setting key plus the received value's `get_debug_type()`
 * only — never the value itself, per the secrets rule in the README's
 * "Settings & secrets" section, which the suite's privacy pin asserts
 * against every unusable dataset value.
 *
 * ## Provenance
 *
 * The contracts live in `detain/phlix-shared`:
 * `Phlix\Shared\Plugin\LifecycleInterface`,
 * `Phlix\Shared\Plugin\ConfigurableInterface`, and
 * `Phlix\Shared\Metadata\MetadataSourceInterface`.
 *
 * @link https://github.com/detain/phlix-docs/blob/master/docs/plugins/developer-guide.md Phlix plugin developer guide
 * @package Phlix\PluginExample
 * @since 0.1.0
 */
final class HelloMetadataProvider implements ConfigurableInterface, LifecycleInterface, MetadataSourceInterface
{
    /**
     * Filesystem path that {@see lookup()} treats as the canonical
     * fixture. The README documents this constant so anyone smoke-testing
     * the plugin knows what to type into the metadata picker.
     */
    public const FIXTURE_PATH = '/test/hello.mkv';

    /**
     * Canonical source name the host keys this source on — the value an
     * admin adds to a `metadata.provider_priority` list to order its
     * consults. Priority only orders: enabling the plugin is what
     * admits per-item calls, and a registered+enabled source is
     * consulted even when no priority list names it.
     * It is persisted ordering data, so it must stay stable once a
     * plugin is installed; forkers rename it to their own unique slug.
     */
    public const SOURCE_NAME = 'example';

    /**
     * External id the fixture answers to: {@see search()} returns it for
     * the query `hello`, and {@see getDetails()} routes it through the
     * {@see FIXTURE_PATH} lookup.
     */
    public const FIXTURE_ID = 'hello';

    /**
     * Media-type slugs {@see supportedMediaTypes()} advertises for this
     * source. The host registers the source under each listed slug and
     * consults it only for matching items, so this is registration
     * data: hoisted to a constant it is defined exactly once and cannot
     * drift per call. The README triad story pins the same list (the
     * source is "registered for `movie` items"); forkers replace the
     * list with every type they can answer for, never the mechanism.
     */
    private const MEDIA_TYPES = ['movie'];

    /**
     * Fallback greeting used when no usable `greeting` reaches the
     * instance through {@see configure()} — on a host the value comes
     * from the persisted store (seeded from the `plugin.json` default
     * at install). Mirrors the default declared in the manifest so the
     * in-class fallback matches what the loader seeds.
     */
    private const DEFAULT_GREETING = 'Hello, World';

    /**
     * Greeting returned as the metadata title. Defaults to
     * {@see DEFAULT_GREETING}; tests and direct instantiations may
     * override it through the constructor, and the host delivers the
     * persisted `greeting` setting through {@see configure()} —
     * the settings seam this reference class implements by design.
     */
    private string $greeting;

    /**
     * PSR-3 sink for the `configure()` diagnostics — see the class
     * docblock's "Logging" section. Defaults to {@see NullLogger} so a
     * directly instantiated provider (tests, in-process demos) emits
     * nothing; the host's real logger arrives through the constructor
     * parameter or, on the normal load path, through
     * {@see onEnable()}'s container pull.
     */
    private LoggerInterface $logger;

    /**
     * @param string               $greeting Override for the greeting
     *     surfaced by the fixture lookups ({@see lookup()} and, through
     *     it, {@see getDetails()}). Tests pass a custom value; the host
     *     delivers the persisted setting via {@see configure()}.
     * @param LoggerInterface|null $logger   Optional PSR-3 logger for
     *     the settings diagnostics. `null` keeps the {@see NullLogger}
     *     until {@see onEnable()} pulls the host's from the container;
     *     tests inject a recording logger through this seam.
     */
    public function __construct(string $greeting = self::DEFAULT_GREETING, ?LoggerInterface $logger = null)
    {
        $this->greeting = $greeting;
        $this->logger = $logger ?? new NullLogger();
    }

    /**
     * Receive the plugin's persisted settings from the host loader.
     *
     * `PluginLoader` calls this exactly once, after the container has
     * built the instance and before {@see onEnable()} — the only channel
     * by which the plugin's live `greeting` reaches it: the persisted
     * store (seeded from the `plugin.json` default at install, edited
     * from the admin Plugins panel) is what is delivered. A missing key,
     * a non-string, or an empty string leaves the current greeting
     * untouched: the manifest already declares
     * `type: string`, so this is the parse-at-the-boundary guard — absorb
     * what is usable, keep the last good value otherwise, and never
     * abort enabling over operator-config noise. The fail-soft stays,
     * but the drop is not silent, and the two drop shapes are told
     * apart: a `greeting` key that is simply absent — the normal state
     * on first enable, before any save — emits one `debug`-level PSR-3
     * line saying it was not provided, while a key that is present but
     * unusable emits a `warning` naming the setting key and the
     * received value's `get_debug_type()`. Neither line ever carries
     * the value itself, per the secrets rule in the README's
     * "Settings & secrets" section — the suite's privacy pin asserts
     * that promise against every unusable dataset value, so a fork
     * that "fixes" the log to print the secret reddens the build. Both
     * lines are prefixed with {@see SOURCE_NAME}, so a fork's rename
     * re-labels its diagnostics as a one-constant edit. The sink is
     * the PSR-3 logger of the class docblock's "Logging" section, so
     * the two levels are filterable by the host's log configuration.
     *
     * @param array<string, mixed> $settings Raw persisted settings map,
     *     keyed by the names declared in `plugin.json`.
     *
     * @return void
     */
    public function configure(array $settings): void
    {
        if (!array_key_exists('greeting', $settings)) {
            $this->logger->debug(
                self::SOURCE_NAME . ': greeting setting not provided — keeping previous value'
            );

            return;
        }

        $greeting = $settings['greeting'];

        if (is_string($greeting) && $greeting !== '') {
            $this->greeting = $greeting;

            return;
        }

        $this->logger->warning(
            self::SOURCE_NAME . ': unusable greeting setting — keeping previous value',
            ['type' => get_debug_type($greeting)],
        );
    }

    /**
     * Loader hook called once when the plugin is enabled.
     *
     * Cheap by contract: the only work here is the documented
     * container pull of the class docblock's "Logging" section —
     * resolve `LoggerInterface::class` from the host container while
     * the sink is still a {@see NullLogger}, guard the lookup with
     * `catch (\Throwable)` so a sparse container degrades instead of
     * throwing, and `instanceof`-check what came back. A fork that
     * needs more host services stores the container itself as a
     * property here. Settings have already been delivered by
     * {@see configure()} at this point, so the very first settings
     * diagnostics ride the constructor logger (or the NullLogger) and
     * only later deliveries reach the host's log — the loader orders
     * the calls, and this is the documented consequence.
     *
     * @param ContainerInterface $container Host PSR-11 container.
     *
     * @return void
     *
     * @since 0.1.0
     */
    public function onEnable(ContainerInterface $container): void
    {
        if ($this->logger instanceof NullLogger) {
            try {
                $logger = $container->get(LoggerInterface::class);
                $this->logger = $logger instanceof LoggerInterface ? $logger : new NullLogger();
            } catch (\Throwable) {
                $this->logger = new NullLogger();
            }
        }
    }

    /**
     * Loader hook called once when the plugin is disabled.
     *
     * No-op for the reference plugin. Real plugins that opened resources
     * in {@see onEnable()} should close them here so the lifecycle is
     * symmetric. The loader also deregisters the source from the
     * `SourceRegistry` on this path, so no artwork or priority state
     * leaks across an enable/disable cycle.
     *
     * @return void
     *
     * @since 0.1.0
     */
    public function onDisable(): void
    {
    }

    /**
     * Returns the PSR-14 listener subscriptions this plugin wants.
     *
     * Metadata providers are invoked synchronously by the host consult
     * path (`Phlix\Media\Metadata\Resolution\PluginSourceConsultation`)
     * and therefore do not need to subscribe to playback or library
     * events. Returning an empty array keeps the loader happy.
     *
     * @return array<class-string, string|callable> Always empty for the
     *     reference plugin.
     *
     * @since 0.1.0
     */
    public function subscribedEvents(): array
    {
        return [];
    }

    /**
     * The canonical, stable source name the host keys this source on.
     *
     * This is the {@see SOURCE_NAME} slug that appears in the
     * `metadata.provider_priority` lists; the admin ordering map selects
     * sources by exactly this string.
     *
     * @return non-empty-string Canonical source name.
     */
    public function sourceName(): string
    {
        return self::SOURCE_NAME;
    }

    /**
     * The media types this source can provide metadata for.
     *
     * The host registers the source under each listed media-type slug
     * and consults it only for matching items. The list comes from the
     * {@see MEDIA_TYPES} constant so the registration data lives in one
     * immutable place. The reference fixture models a movie file; a
     * real provider replaces the list with every type it can answer for
     * (e.g. `['anime', 'series']`).
     *
     * @return list<non-empty-string> Media-type slugs.
     */
    public function supportedMediaTypes(): array
    {
        return self::MEDIA_TYPES;
    }

    /**
     * Search this source for items matching a free-text query.
     *
     * The host calls this first in the metadata triad; the returned
     * external ids are then fed to {@see getDetails()} and
     * {@see getImages()}. The reference source recognises exactly one
     * query — the fixture id `hello` — and ranks the fixture first;
     * every other query yields zero matches.
     *
     * Result volume is a budget too: the host's auto-match path takes
     * the first hit per source, so return only top-K candidates —
     * every extra row costs fetch/serialize work that is discarded.
     *
     * @param string               $query   Free-text query (e.g. a title
     *     parsed from a filename).
     * @param array<string, mixed> $options Optional hints such as
     *     `year`/`language`; unknown keys are ignored.
     *
     * @return list<array{id: non-empty-string, title: string}> Zero or
     *     one fixture match, best-match first.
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
     * Fetch the full metadata record for an external id.
     *
     * Routes the fixture id through {@see lookup()} so the greeting
     * shape lives in exactly one place. Unknown ids return an empty
     * array — absent keys, not null-filled maps, are how "no data"
     * travels through this contract.
     *
     * @param string               $externalId External id from
     *     {@see search()}.
     * @param array<string, mixed> $options    Optional hints such as
     *     `language`; unknown keys are ignored.
     *
     * @return array<string, mixed> Detailed metadata, or `[]` when the
     *     id is unknown.
     */
    public function getDetails(string $externalId, array $options = []): array
    {
        if ($externalId !== self::FIXTURE_ID) {
            return [];
        }

        return $this->lookup(self::FIXTURE_PATH);
    }

    /**
     * Fetch image URLs for an external id, grouped by type.
     *
     * The reference source ships no artwork, so every lookup — known id
     * or not — answers with an empty array, which is the
     * contract-legal way to report "no images". A fork replaces this
     * with type groups such as `['poster' => [['url' => ...]]]`.
     *
     * @param string $externalId External id from {@see search()}.
     *
     * @return array<string, list<array{url: non-empty-string, width?: int, height?: int}>>
     *     Always empty for the reference plugin.
     */
    public function getImages(string $externalId): array
    {
        return [];
    }

    /**
     * Demonstration fixture lookup — didactic, not a host entry point.
     *
     * Returns the configured greeting as the title when called with the
     * well-known {@see FIXTURE_PATH}; returns an empty array for any
     * other input. The host never calls this method: the server drives
     * metadata through the `MetadataSourceInterface` triad above, and
     * {@see getDetails()} routes the fixture id through this helper.
     *
     * @param string $filePath Absolute filesystem path of the media
     *     item the metadata picker is asking about.
     *
     * @return array{title: string}|array{} Matched fixture payload or
     *     an empty array when the path is not recognised.
     *
     * @since 0.1.0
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
