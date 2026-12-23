<?php

/**
 * Manifest-to-contract pins for the reference plugin.
 *
 * @copyright 2026 Joe Huss <detain@interserver.net>
 * @license   MIT
 */

declare(strict_types=1);

namespace Phlix\PluginExample\Tests;

use Phlix\PluginExample\HelloMetadataProvider;
use Phlix\Shared\Metadata\MetadataSourceInterface;
use Phlix\Shared\Plugin\ConfigurableInterface;
use Phlix\Shared\Plugin\EventNameMap;
use Phlix\Shared\Plugin\LifecycleInterface;
use Phlix\Shared\Plugin\ManifestType;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionClassConstant;

/**
 * Proves the shipped `plugin.json` and the reference class agree.
 *
 * The manifest is the contract the host actually reads: `entry` names the
 * class `Phlix\Plugins\PluginLoader` instantiates, the three shared
 * interfaces decide what the loader does with that instance (lifecycle
 * hooks, settings delivery through `configure()`, registration as a
 * metadata source), and `settings.greeting.default` is what the loader
 * persists before `configure()` ever runs. None of those relationships
 * was checked anywhere before this suite, so a class rename, a dropped
 * interface, or a manifest typo shipped green. These pins are the lesson
 * the template hands every fork: the manifest is load-bearing, and it is
 * cheap to prove it in CI.
 *
 * The join pins added for the manifest↔runtime contract round extend the
 * same idea to the remaining manifest fields the host consults: the
 * declared `events` aliases must agree with what the entry class actually
 * subscribes (the README's "validation metadata" law — the manifest
 * declares, `subscribedEvents()` subscribes), `type` must be a real case
 * of the shipped `ManifestType` enum and round-trip through it without
 * re-casing, and `name` must keep the `phlix-plugin-` prefix the
 * installer and catalog key off. Test methods follow the repo's
 * `test_snake_case_*` naming rule (`.claude/rules/testing-patterns.md`);
 * the only sanctioned camelCase exception is the guard suite's family.
 */
final class ManifestContractTest extends TestCase
{
    private const MANIFEST_PATH = __DIR__ . '/../plugin.json';

    /**
     * Decode the shipped manifest. Every test starts from this parse, so
     * an unreadable or malformed manifest fails loudly here instead of
     * degrading into confusing per-key misses downstream.
     *
     * @return array<string, mixed> The manifest as a keyed array.
     */
    private function manifest(): array
    {
        $raw = file_get_contents(self::MANIFEST_PATH);

        $this->assertIsString(
            $raw,
            'plugin.json must sit next to composer.json — the host installs through it',
        );

        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        $this->assertIsArray($decoded, 'plugin.json must decode to a JSON object');

        return $decoded;
    }

    public function test_manifest_entry_names_the_loadable_reference_class(): void
    {
        $entry = $this->manifest()['entry'] ?? null;

        $this->assertIsString($entry, 'plugin.json must carry a string "entry" FQCN');

        $this->assertTrue(
            class_exists($entry),
            "manifest entry '{$entry}' must resolve through the Composer autoloader",
        );

        $this->assertSame(
            HelloMetadataProvider::class,
            $entry,
            'the reference manifest and the reference class must name each other',
        );
    }

    public function test_manifest_entry_implements_the_shipped_contracts(): void
    {
        $entry = $this->manifest()['entry'] ?? null;

        $this->assertIsString($entry);

        // The use-imports above resolve from detain/phlix-shared via the
        // autoloader — since the dev-stubs fallback was retired these
        // shipped interfaces are the only definitions on the classpath,
        // so conformance here is conformance to the real contracts.
        $contracts = [
            LifecycleInterface::class,
            ConfigurableInterface::class,
            MetadataSourceInterface::class,
        ];

        foreach ($contracts as $contract) {
            $this->assertTrue(
                is_subclass_of($entry, $contract),
                "the manifest entry must implement {$contract}; the host silently"
                    . ' skips plugins that do not (no settings delivery, no'
                    . ' metadata registration)',
            );
        }
    }

    public function test_manifest_greeting_default_mirrors_the_class_constant(): void
    {
        $settings = $this->manifest()['settings'] ?? null;
        $this->assertIsArray(
            $settings,
            'plugin.json must carry a "settings" object the host persists before configure()',
        );

        $greeting = $settings['greeting'] ?? null;
        $this->assertIsArray(
            $greeting,
            'the "greeting" setting must be an object of label/description/default metadata',
        );

        $default = $greeting['default'] ?? null;

        $this->assertIsString(
            $default,
            'plugin.json must declare a string default for the greeting setting',
        );

        $reflection = new ReflectionClass(HelloMetadataProvider::class);

        $this->assertTrue(
            $reflection->hasConstant('DEFAULT_GREETING'),
            'HelloMetadataProvider must keep the private DEFAULT_GREETING that the'
                . ' manifest default and the constructor fallback mirror',
        );

        $this->assertSame(
            (new ReflectionClassConstant(HelloMetadataProvider::class, 'DEFAULT_GREETING'))->getValue(),
            $default,
            'the persisted manifest default and the in-class fallback must be the'
                . ' same string, or an untouched install renders one greeting and'
                . ' a settings round-trip silently switches it',
        );
    }

    /**
     * The manifest's declared `events` aliases must equal the aliases the
     * entry class's `subscribedEvents()` keys canonicalize to through the
     * shipped `EventNameMap`.
     *
     * The README states the law this pin encodes: the `events` list is
     * validation metadata the host's fail-fast check validates, while
     * `subscribedEvents()` is what really subscribes listeners. The two
     * sides speak different vocabularies — the manifest carries aliases
     * like `phlix.library.item.added`, the class carries event-class
     * FQCNs — so they are joined through `EventNameMap::toAlias()` before
     * comparing: a raw FQCN-vs-alias comparison would redden a fork that
     * does everything right, and comparing only for set agreement would
     * bless a pair that matches just because both sides carry the same
     * typo. For the reference plugin both sides are the empty set, so the
     * pin is a tripwire aimed at the fork: declare an alias without
     * subscribing (dead validation entry the host may one day reject),
     * subscribe without declaring (listeners the manifest never admits),
     * or subscribe an FQCN the map has no alias for (a mistyped name no
     * manifest could honestly declare) and this test reddens the
     * template's CI before the fork ships the drift.
     */
    public function test_manifest_events_match_the_entry_class_subscriptions(): void
    {
        $manifest = $this->manifest();

        $entry = $manifest['entry'] ?? null;
        $this->assertIsString($entry);

        $declared = $manifest['events'] ?? null;
        $this->assertIsArray(
            $declared,
            'plugin.json must carry an "events" array — the reference plugin'
                . ' declares the empty set explicitly rather than omitting the key',
        );

        $declaredAliases = [];
        foreach ($declared as $alias) {
            $this->assertIsString(
                $alias,
                'every declared "events" entry must be a string alias the host can'
                    . ' validate against Phlix\Shared\Plugin\EventNameMap',
            );
            $declaredAliases[] = $alias;
        }

        // Zero-argument construction is part of the template contract: the
        // reference entry resolves every constructor parameter by default so
        // the subscription set is reachable without host context.
        $entryInstance = new $entry();
        $this->assertInstanceOf(
            LifecycleInterface::class,
            $entryInstance,
            'subscribedEvents() is a lifecycle-contract method — a manifest entry'
                . ' that does not implement LifecycleInterface has no subscriptions'
                . ' to compare the declared set against',
        );

        $subscribed = array_keys($entryInstance->subscribedEvents());

        // Canonicalize the subscription side before comparing: the keys
        // are event-class FQCNs, the manifest speaks aliases. An FQCN the
        // shipped map does not know canonicalizes to null and fails the
        // guard below, so a mistyped subscription cannot pass as a
        // matching pair of mistakes on either side of the manifest.
        $canonical = array_map([EventNameMap::class, 'toAlias'], $subscribed);

        $this->assertNotContains(
            null,
            $canonical,
            'every subscribedEvents() key must be a shared event class that'
                . ' Phlix\Shared\Plugin\EventNameMap can canonicalize to a'
                . ' manifest alias — an unknown or mistyped FQCN can never'
                . ' be honestly declared in plugin.json',
        );

        $declaredSet = $declaredAliases;
        sort($declaredSet);
        sort($canonical);

        $this->assertSame(
            $declaredSet,
            $canonical,
            'the manifest "events" alias set must equal the subscribedEvents()'
                . ' key set once canonicalized through'
                . ' Phlix\Shared\Plugin\EventNameMap::toAlias() — the README'
                . ' makes the manifest the declaration and the class the'
                . ' subscription, and one-sided drift is exactly the fork'
                . ' mistake the template must catch early',
        );
    }

    /**
     * The manifest's `type` must be a real case of the shared
     * `ManifestType` enum and round-trip through `tryFrom` byte-for-byte.
     *
     * The enum is the shipped SSOT for the eleven categories that mirror
     * `manifest.schema.json`'s `type` enum, so proving against it (rather
     * than a re-listed literal set in this test) keeps the pin honest
     * across shared releases. The value round-trip pins the exact
     * kebab-case spelling: a fork that writes `metadata_provider` or
     * `MetadataProvider` fails here the way the host's schema validation
     * would fail it at install.
     */
    public function test_manifest_type_round_trips_through_the_shared_manifest_type_enum(): void
    {
        $type = $this->manifest()['type'] ?? null;

        $this->assertIsString($type, 'plugin.json must declare a string "type"');

        $case = ManifestType::tryFrom($type);

        $this->assertNotNull(
            $case,
            "the manifest type '{$type}' must be one of the shipped"
                . ' Phlix\Shared\Plugin\ManifestType cases — the same enum the'
                . ' bundled manifest schema mirrors',
        );

        $this->assertSame(
            $type,
            $case->value,
            "the resolved case '{$case->name}' must carry the manifest string"
                . ' verbatim, so kebab-case drift cannot slip between the'
                . ' manifest and the schema vocabulary',
        );
    }

    /**
     * The plugin `name` must keep the `phlix-plugin-` prefix.
     *
     * The installer, the plugin catalog, and the estate's packaging
     * conventions all key off that prefix (see README "Fork as a
     * starter": a new name "must start with phlix-plugin-"); a template
     * that ships an un-prefixed name hands every fork a manifest the
     * host side quietly mis-routes.
     */
    public function test_manifest_name_keeps_the_phlix_plugin_prefix(): void
    {
        $name = $this->manifest()['name'] ?? null;

        $this->assertIsString($name, 'plugin.json must declare a string "name"');

        $this->assertTrue(
            str_starts_with($name, 'phlix-plugin-'),
            "plugin name '{$name}' must start with the 'phlix-plugin-' prefix"
                . ' the installer and catalog key off',
        );
    }
}
