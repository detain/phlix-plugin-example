<?php

/**
 * Behavioral pins for HelloMetadataProvider.
 *
 * @copyright 2026 Joe Huss <detain@interserver.net>
 * @license   MIT
 */

declare(strict_types=1);

namespace Phlix\PluginExample\Tests;

use Phlix\PluginExample\HelloMetadataProvider;
use Phlix\Shared\Plugin\ConfigurableInterface;
use Phlix\Shared\Plugin\LifecycleInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\AbstractLogger;
use Psr\Log\LogLevel;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use ReflectionProperty;

/**
 * Behavioral pins for the reference {@see HelloMetadataProvider} plugin.
 *
 * Exercises the plugin's own contract in isolation — the settings seam
 * ({@see HelloMetadataProvider::configure()}), the host-driven metadata
 * pair ({@see HelloMetadataProvider::search()} →
 * {@see HelloMetadataProvider::getDetails()}), the identity pair
 * ({@see HelloMetadataProvider::sourceName()} →
 * {@see HelloMetadataProvider::supportedMediaTypes()}) with the empty
 * {@see HelloMetadataProvider::getImages()} contract, the didactic lookup
 * helper, empty event bindings and lifecycle no-ops — so the template can
 * be verified with `composer install && vendor/bin/phpunit`, with or
 * without the host application on the classpath.
 *
 * ## The configure() diagnostic pins and the injected PSR-3 logger
 *
 * `HelloMetadataProvider::configure()` reports an absent or unusable
 * `greeting` through a `Psr\Log\LoggerInterface` — never `error_log()`
 * (see the class docblock's "Logging" section and
 * {@see self::test_src_carries_no_error_log_call()}). These pins inject
 * a {@see RecordingLogger} through the constructor's `$logger` seam and
 * read back the records it wrote down: level, message and context are
 * asserted as data rather than scraped off a byte channel, which is
 * what lets the "never the value itself" privacy promise be enforced as
 * a negative assertion over the flattened record. It also keeps the
 * suite off any PHPUnit-version-specific venue — the `expectOutputRegex()`
 * pins this file retired first, and the `ini_set('error_log', …)`
 * capture it retired second, both rotted on the machinery rather than
 * on the behavior.
 */
final class HelloMetadataProviderTest extends TestCase
{
    public function test_returns_hello_world_for_known_fixture_path(): void
    {
        $provider = new HelloMetadataProvider();

        $result = $provider->lookup(HelloMetadataProvider::FIXTURE_PATH);

        $this->assertSame(['title' => 'Hello, World'], $result);
    }

    public function test_returns_empty_for_unknown_path(): void
    {
        $provider = new HelloMetadataProvider();

        $this->assertSame([], $provider->lookup('/library/movies/unknown.mkv'));
    }

    public function test_constructor_greeting_overrides_default(): void
    {
        $provider = new HelloMetadataProvider('Hola, Mundo');

        $this->assertSame(
            ['title' => 'Hola, Mundo'],
            $provider->lookup(HelloMetadataProvider::FIXTURE_PATH),
        );
    }

    public function test_subscribed_events_is_empty(): void
    {
        $provider = new HelloMetadataProvider();

        $this->assertSame([], $provider->subscribedEvents());
    }

    public function test_on_enable_accepts_container_and_returns_void(): void
    {
        $provider = new HelloMetadataProvider();
        $container = $this->createStub(ContainerInterface::class);

        // The `: void` return type is enforced by PHP itself — a hook that
        // returned a value would fatal here — so surviving the call with the
        // container accepted is the whole assertion; capturing the result to
        // assertNull it would pin a type the language already rejects.
        $provider->onEnable($container);

        $this->addToAssertionCount(1);
    }

    public function test_on_disable_returns_void(): void
    {
        $provider = new HelloMetadataProvider();

        // Same law as onEnable(): `: void` is language-enforced, so a clean
        // invocation is the assertion — nothing observable leaks to capture.
        $provider->onDisable();

        $this->addToAssertionCount(1);
    }

    public function test_lookup_with_similar_path_returns_empty(): void
    {
        $provider = new HelloMetadataProvider();

        // Paths that are similar but not exact matches
        $this->assertSame([], $provider->lookup('/test/hello.mkv1'));
        $this->assertSame([], $provider->lookup('/test/hello.mk'));
        $this->assertSame([], $provider->lookup('/test/hello.mkv '));
        $this->assertSame([], $provider->lookup(' /test/hello.mkv'));
        $this->assertSame([], $provider->lookup('/test/hello'));
    }

    public function test_lookup_with_empty_string_returns_empty(): void
    {
        $provider = new HelloMetadataProvider();

        $this->assertSame([], $provider->lookup(''));
    }

    public function test_lookup_is_case_sensitive(): void
    {
        $provider = new HelloMetadataProvider();

        // Exact case match should work
        $this->assertSame(['title' => 'Hello, World'], $provider->lookup(HelloMetadataProvider::FIXTURE_PATH));
        // Different case should not match
        $this->assertSame([], $provider->lookup('/TEST/HELLO.MKV'));
        $this->assertSame([], $provider->lookup('/Test/Hello.mkv'));
    }

    public function test_fixture_path_constant_has_expected_value(): void
    {
        // Sanctioned literal: this pin is the one place the raw path belongs — it defines the constant's value.
        $this->assertSame('/test/hello.mkv', HelloMetadataProvider::FIXTURE_PATH);
    }

    public function test_lookup_with_root_path_does_not_match(): void
    {
        $provider = new HelloMetadataProvider();

        // The fixture path is specifically /test/hello.mkv
        // Root level paths should not match
        $this->assertSame([], $provider->lookup('/hello.mkv'));
        $this->assertSame([], $provider->lookup('/test'));
    }

    public function test_lookup_with_null_bytes_in_path_returns_empty(): void
    {
        $provider = new HelloMetadataProvider();

        // Null bytes in path should result in no match
        $this->assertSame([], $provider->lookup("/test/hello.mkv\0"));
        $this->assertSame([], $provider->lookup("\0/test/hello.mkv"));
    }

    public function test_readme_in_process_demo_holds(): void
    {
        // Mirrors the README "Use" snippet line for line: the host's
        // settings channel, then the two triad calls the demo echoes,
        // then the didactic helper. If this test changes, the README
        // must too.
        $provider = new HelloMetadataProvider();
        $provider->configure(['greeting' => 'Bonjour, Monde']);

        $this->assertSame([['id' => 'hello', 'title' => 'Bonjour, Monde']], $provider->search('hello'));
        $this->assertSame(['title' => 'Bonjour, Monde'], $provider->getDetails('hello'));
        // Exemption from the FIXTURE_PATH rule: the README snippet prints the raw path,
        // and this test mirrors it verbatim.
        $this->assertSame(['title' => 'Bonjour, Monde'], $provider->lookup('/test/hello.mkv'));
        $this->assertSame([], $provider->lookup('/anything/else'));
    }

    public function test_configure_applies_string_greeting_to_search_and_get_details(): void
    {
        $provider = new HelloMetadataProvider();

        $provider->configure(['greeting' => 'Hallo, Welt']);

        $this->assertSame(
            [['id' => HelloMetadataProvider::FIXTURE_ID, 'title' => 'Hallo, Welt']],
            $provider->search(HelloMetadataProvider::FIXTURE_ID),
        );
        $this->assertSame(
            ['title' => 'Hallo, Welt'],
            $provider->getDetails(HelloMetadataProvider::FIXTURE_ID),
        );
    }

    public function test_configure_overrides_constructor_greeting(): void
    {
        $provider = new HelloMetadataProvider('Hola, Mundo');

        $provider->configure(['greeting' => 'Ciao, Mondo']);

        $this->assertSame(['title' => 'Ciao, Mondo'], $provider->getDetails('hello'));
    }

    public function test_configure_ignores_unrelated_settings_keys(): void
    {
        // No `greeting` key at all — the first-boot state that must be told
        // apart from an unusable value: the diagnostic says "not provided",
        // never the alarming "unusable" wording.
        $logger = new RecordingLogger();
        $provider = new HelloMetadataProvider(logger: $logger);

        $provider->configure(['api_key' => 'not-a-greeting', 'timeout' => 5]);

        $record = $this->singleDiagnostic($logger);
        $this->assertSame(LogLevel::DEBUG, $record['level']);
        $this->assertSame(
            HelloMetadataProvider::SOURCE_NAME . ': greeting setting not provided — keeping previous value',
            $record['message'],
        );
        $this->assertSame(['title' => 'Hello, World'], $provider->getDetails('hello'));
    }

    /**
     * Settings maps carrying a `greeting` key the boundary must absorb
     * without touching the greeting: an empty string, and every non-string
     * shape a hand-edited or corrupted settings row could carry. Each row
     * also names the value's rendered string so the privacy pin knows what
     * the diagnostic must never contain — empty for the values whose only
     * printable form is the type name the message reports on purpose.
     *
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function unusableGreetingSettings(): array
    {
        return [
            'empty string' => [['greeting' => ''], ''],
            'null' => [['greeting' => null], ''],
            'integer' => [['greeting' => 42], '42'],
            'float' => [['greeting' => 1.5], '1.5'],
            'boolean true' => [['greeting' => true], ''],
            'boolean false' => [['greeting' => false], ''],
            'list of strings' => [['greeting' => ['Bonjour']], 'Bonjour'],
            'stringable object' => [['greeting' => new class {
                public function __toString(): string
                {
                    return 'Bonjour';
                }
            }], 'Bonjour'],
        ];
    }

    /**
     * Settings maps with no `greeting` key at all — the normal state on
     * first enable, before the operator has ever saved the setting, which
     * must be reported as "not provided" rather than as unusable.
     *
     * @return array<string, array{0: array<string, mixed>}>
     */
    public static function absentGreetingSettings(): array
    {
        return [
            'empty settings map' => [[]],
        ];
    }

    /**
     * @param array<string, mixed> $settings
     */
    #[DataProvider('absentGreetingSettings')]
    public function test_configure_reports_an_absent_greeting_as_not_provided(array $settings): void
    {
        $logger = new RecordingLogger();
        $provider = new HelloMetadataProvider(logger: $logger);

        // Absence is benign, so the diagnostic is a debug record saying
        // "not provided" — never the "unusable" wording that belongs to a
        // present-but-bad value.
        $provider->configure($settings);

        $record = $this->singleDiagnostic($logger);
        $this->assertSame(LogLevel::DEBUG, $record['level']);
        $this->assertSame(
            HelloMetadataProvider::SOURCE_NAME . ': greeting setting not provided — keeping previous value',
            $record['message'],
        );
        $this->assertStringNotContainsString('unusable', $record['message']);
        $this->assertSame(['title' => 'Hello, World'], $provider->getDetails('hello'));
    }

    /**
     * @param array<string, mixed> $settings
     */
    #[DataProvider('unusableGreetingSettings')]
    public function test_configure_keeps_default_greeting_for_unusable_value(
        array $settings,
        string $renderedValue,
    ): void {
        $logger = new RecordingLogger();
        $provider = new HelloMetadataProvider(logger: $logger);

        $provider->configure($settings);

        // Present but unusable is the warning shape: the level is data on
        // the record, the message names the key, and the context reports
        // the received type — nothing else.
        $record = $this->singleDiagnostic($logger);
        $this->assertSame(LogLevel::WARNING, $record['level']);
        $this->assertSame(
            HelloMetadataProvider::SOURCE_NAME . ': unusable greeting setting — keeping previous value',
            $record['message'],
        );
        $this->assertSame(['type' => get_debug_type($settings['greeting'])], $record['context']);
        $this->assertDiagnosticCarriesNoSettingValue($record, $renderedValue);
        $this->assertSame(['title' => 'Hello, World'], $provider->getDetails('hello'));
        $this->assertSame(
            [['id' => 'hello', 'title' => 'Hello, World']],
            $provider->search('hello'),
        );
    }

    /**
     * @param array<string, mixed> $settings
     */
    #[DataProvider('unusableGreetingSettings')]
    public function test_configure_keeps_last_good_greeting_for_unusable_value(
        array $settings,
        string $renderedValue,
    ): void {
        $logger = new RecordingLogger();
        $provider = new HelloMetadataProvider(logger: $logger);

        // The valid delivery is silent: the absorb rule writes nothing to
        // the sink, so the record count proves the guard did not run.
        $provider->configure(['greeting' => 'Bonjour, Monde']);
        $this->assertSame([], $logger->records);

        $provider->configure($settings);

        $record = $this->singleDiagnostic($logger);
        $this->assertSame(LogLevel::WARNING, $record['level']);
        $this->assertSame(
            HelloMetadataProvider::SOURCE_NAME . ': unusable greeting setting — keeping previous value',
            $record['message'],
        );
        $this->assertDiagnosticCarriesNoSettingValue($record, $renderedValue);
        $this->assertSame(['title' => 'Bonjour, Monde'], $provider->getDetails('hello'));
    }

    /**
     * The single diagnostic record one `configure()` call wrote to the
     * injected logger — exactly one, or the pin fails: a silent drop is as
     * unteachable as a double-emit, and this is what the older byte-channel
     * capture proved by returning the emitted line.
     *
     * @return array{level: string, message: string, context: array<mixed>}
     */
    private function singleDiagnostic(RecordingLogger $logger): array
    {
        $this->assertCount(1, $logger->records);

        /** @var array{level: string, message: string, context: array<mixed>} $record */
        $record = $logger->records[0];

        return $record;
    }

    /**
     * The teeth of the "never the value itself" promise: no fragment of the
     * injected setting value may appear anywhere in the record the logger
     * received — message and context alike, flattened as JSON. A fork that
     * "fixes" the diagnostic to print the value — which the README's
     * **Settings & secrets** rule forbids because the same seam carries real
     * API keys — reddens this pin instead of shipping the leak.
     *
     * Fragments start at three characters: a one- or two-character probe
     * would collide with ordinary prose in the message ('r' from 'previous')
     * and convict honest text. The whole value is always probed, however
     * short it renders.
     *
     * @param array{level: string, message: string, context: array<mixed>} $record
     */
    private function assertDiagnosticCarriesNoSettingValue(array $record, string $renderedValue): void
    {
        // An array interpolated into a string becomes 'Array' — what a
        // value-printing "fix" would emit for the list-of-strings row.
        $this->assertStringNotContainsString('Array', $record['message']);

        $flat = (string) json_encode($record);

        $length = strlen($renderedValue);
        if ($length === 0) {
            return;
        }

        for ($fragment = $length; $fragment >= min(3, $length); $fragment--) {
            for ($offset = 0; $offset + $fragment <= $length; $offset++) {
                $this->assertStringNotContainsString(substr($renderedValue, $offset, $fragment), $flat);
            }
        }
    }

    public function test_configure_accepts_whitespace_only_greeting_verbatim(): void
    {
        // The absorb rule rejects only the empty string; anything else that
        // is a string is the operator's choice and passes through untrimmed.
        $provider = new HelloMetadataProvider();

        $provider->configure(['greeting' => ' ']);

        $this->assertSame(['title' => ' '], $provider->getDetails('hello'));
    }

    public function test_search_returns_fixture_match_for_fixture_id(): void
    {
        $provider = new HelloMetadataProvider();

        $this->assertSame(
            [['id' => 'hello', 'title' => 'Hello, World']],
            $provider->search(HelloMetadataProvider::FIXTURE_ID),
        );
    }

    public function test_search_ignores_options(): void
    {
        $provider = new HelloMetadataProvider();

        $this->assertSame(
            [['id' => 'hello', 'title' => 'Hello, World']],
            $provider->search('hello', ['year' => 2026, 'language' => 'fr', 'unknown' => true]),
        );
        $this->assertSame([], $provider->search('goodbye', ['year' => 2026]));
    }

    public function test_search_returns_empty_for_non_fixture_queries(): void
    {
        $provider = new HelloMetadataProvider();

        $this->assertSame([], $provider->search(''));
        $this->assertSame([], $provider->search('goodbye'));
        $this->assertSame([], $provider->search('Hello'));
        $this->assertSame([], $provider->search('HELLO'));
        $this->assertSame([], $provider->search(' hello'));
        $this->assertSame([], $provider->search('hello '));
        $this->assertSame([], $provider->search('hello world'));
        $this->assertSame([], $provider->search(HelloMetadataProvider::FIXTURE_PATH));
    }

    public function test_get_details_routes_fixture_id_through_lookup(): void
    {
        $provider = new HelloMetadataProvider('Hej, Verden');

        $this->assertSame(
            $provider->lookup(HelloMetadataProvider::FIXTURE_PATH),
            $provider->getDetails(HelloMetadataProvider::FIXTURE_ID),
        );
        $this->assertSame(['title' => 'Hej, Verden'], $provider->getDetails('hello', ['language' => 'da']));
    }

    public function test_get_details_returns_empty_for_unknown_ids(): void
    {
        $provider = new HelloMetadataProvider();

        $this->assertSame([], $provider->getDetails(''));
        $this->assertSame([], $provider->getDetails('goodbye'));
        $this->assertSame([], $provider->getDetails('Hello'));
        $this->assertSame([], $provider->getDetails('hello '));
        // The id and the path are separate key spaces: a path is not an id.
        $this->assertSame([], $provider->getDetails(HelloMetadataProvider::FIXTURE_PATH));
    }

    public function test_search_result_id_feeds_get_details(): void
    {
        // The host's triad order: every id search() hands back must resolve
        // through getDetails() to the same title search() advertised.
        $provider = new HelloMetadataProvider();
        $provider->configure(['greeting' => 'Bonjour, Monde']);

        $matches = $provider->search('hello');

        $this->assertCount(1, $matches);
        foreach ($matches as $match) {
            $this->assertSame(['title' => $match['title']], $provider->getDetails($match['id']));
        }
    }

    public function test_source_name_returns_the_source_name_constant(): void
    {
        // README triad story: the reference source identifies itself as
        // `example` — the slug an admin adds to a
        // `metadata.provider_priority` list. Pin the identity pair to
        // the public constant the admin-facing docs quote.
        $provider = new HelloMetadataProvider();

        $this->assertSame(HelloMetadataProvider::SOURCE_NAME, $provider->sourceName());
    }

    public function test_supported_media_types_is_the_movie_list(): void
    {
        // README triad story: registered for `movie` items
        // (`supportedMediaTypes()`). The value comes from the private
        // MEDIA_TYPES constant; pin the contract-visible shape.
        $provider = new HelloMetadataProvider();

        $this->assertSame(['movie'], $provider->supportedMediaTypes());
    }

    public function test_get_images_returns_empty_contract_shape(): void
    {
        // README triad story: getImages() always returns `[]` — the
        // reference ships no artwork, and an empty map is the
        // contract-legal way to say so. Holds for the fixture id and
        // for any other id alike.
        $provider = new HelloMetadataProvider();

        $this->assertSame([], $provider->getImages(HelloMetadataProvider::FIXTURE_ID));
        $this->assertSame([], $provider->getImages(''));
        $this->assertSame([], $provider->getImages('goodbye'));
    }

    public function test_recording_entry_observes_configure_before_on_enable(): void
    {
        // The loader's enable ceremony calls configure() exactly once
        // after instantiation and before onEnable() — see
        // Phlix\Shared\Plugin\ConfigurableInterface ("BEFORE
        // LifecycleInterface::onEnable() runs") and the host's
        // Phlix\Plugins\PluginLoader, which applies persisted settings
        // immediately before invoking onEnable(). We replay that order
        // through the recording wrapper so the ceremony itself — not just
        // each half — is pinned: configure() then onEnable(), and the
        // delivered settings already visible when onEnable() runs.
        //
        // The wrapper keeps no settings of its own: it hands both calls to
        // a real provider and writes down what THAT answered (finding
        // example-035 — while it stored its own copy of the absorb rule,
        // its self-report could only ever agree with itself). So every
        // value below is a claim about the real entry that the wrapper can
        // get wrong, and the two control rows are exactly how: a wrapper
        // that hardcodes its call order reddens row 2, and one that
        // infers "the settings arrived" from having seen configure()
        // reddens row 3.
        $container = $this->createStub(ContainerInterface::class);

        // Row 1 — the ceremony as the loader runs it.
        $provider = new HelloMetadataProvider();
        $entry = new RecordingEntry($provider);

        $entry->configure(['greeting' => 'Bonjour, Monde']);
        $entry->onEnable($container);

        $this->assertSame(['configure', 'onEnable'], $entry->callOrder);
        $this->assertSame(['title' => 'Bonjour, Monde'], $entry->greetingAtEnable);
        // And it is still what the host reads back once the ceremony is
        // over: onEnable() arrived after the delivery and reset nothing.
        $this->assertSame(
            ['title' => 'Bonjour, Monde'],
            $provider->getDetails(HelloMetadataProvider::FIXTURE_ID),
        );

        // Row 2 — control: onEnable() with no configure() before it. The
        // wrapper reports the single call it actually received, and the
        // real entry answers its constructor default — so the observation
        // cannot be a hardcoded pair of lines.
        $neverConfigured = new HelloMetadataProvider();
        $skipped = new RecordingEntry($neverConfigured);

        $skipped->onEnable($container);

        $this->assertSame(['onEnable'], $skipped->callOrder);
        $this->assertSame(['title' => 'Hello, World'], $skipped->greetingAtEnable);

        // Row 3 — control: configure() ran, but delivered a value the real
        // boundary refuses to absorb, so the greeting is unchanged. The
        // observation follows that outcome rather than the call, and it
        // can only do so by reading src: a wrapper that recorded the
        // settings argument it saw would report an empty title here.
        $rejectedLogger = new RecordingLogger();
        $rejected = new HelloMetadataProvider(logger: $rejectedLogger);
        $entry = new RecordingEntry($rejected);

        // src logs the drop through the injected sink — the record is also
        // the proof the guard really ran.
        $entry->configure(['greeting' => '']);

        $this->assertStringContainsString(
            'unusable greeting setting',
            $this->singleDiagnostic($rejectedLogger)['message'],
        );
        $this->assertSame(['configure'], $entry->callOrder);

        $entry->onEnable($container);

        $this->assertSame(['configure', 'onEnable'], $entry->callOrder);
        $this->assertSame(['title' => 'Hello, World'], $entry->greetingAtEnable);
        $this->assertSame(
            ['title' => 'Hello, World'],
            $rejected->getDetails(HelloMetadataProvider::FIXTURE_ID),
        );
    }

    public function test_configured_greeting_survives_the_enable_ceremony(): void
    {
        // The other side of the same ceremony, driving the real entry:
        // a greeting delivered by configure() must still be what the
        // host sees after onEnable() — the loader orders the calls so
        // onEnable() cannot arrive before the settings, and the
        // reference's onEnable() resolves the host logger and never
        // resets the configured value. search() and getDetails() are
        // the host's read-back path for that value.
        $container = $this->createStub(ContainerInterface::class);
        $provider = new HelloMetadataProvider();

        $provider->configure(['greeting' => 'Hallo, Welt']);
        $provider->onEnable($container);

        $this->assertSame(
            [['id' => HelloMetadataProvider::FIXTURE_ID, 'title' => 'Hallo, Welt']],
            $provider->search('hello')
        );
        $this->assertSame(
            ['title' => 'Hallo, Welt'],
            $provider->getDetails(HelloMetadataProvider::FIXTURE_ID)
        );
    }

    public function test_src_carries_no_error_log_call(): void
    {
        // The estate route for a plugin diagnostic is PSR-3 (see the class
        // docblock's "Logging" section), and the template is what every
        // fork copies — so the rule is pinned as a source scan, not left to
        // prose. The call shape is what is searched: the class docblock
        // names the builtin to forbid it, and a docblock mention is not a
        // diagnostic path.
        $files = glob(dirname(__DIR__) . '/src/*.php');
        $this->assertIsArray($files);
        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $this->assertMatchesRegularExpression(
                '/^(?!.*error_log\s*\().*$/s',
                (string) file_get_contents($file),
                sprintf(
                    '%s calls the error_log builtin from library code — route the diagnostic through'
                    . ' the injected Psr\\Log\\LoggerInterface instead.',
                    basename($file),
                ),
            );
        }
    }

    public function test_the_default_sink_is_a_null_logger(): void
    {
        // Total-by-default is the teaching point a bare `new` proves: a
        // provider nobody wired a logger into still answers every call, it
        // just emits nothing.
        $sink = $this->sinkOf(new HelloMetadataProvider());

        $this->assertInstanceOf(NullLogger::class, $sink);
    }

    public function test_on_enable_resolves_the_host_logger_from_the_container(): void
    {
        // The normal load path: PHP-DI leaves the optional constructor
        // parameter at its null default (autowiring skips optional
        // parameters), so the host's logger arrives through the onEnable()
        // pull. The loader calls configure() BEFORE onEnable(), which is
        // why the pre-enable drop lands on the NullLogger and the
        // post-enable one on the host's sink — the documented ordering
        // consequence, pinned rather than narrated.
        $hostLogger = new RecordingLogger();
        $container = $this->createStub(ContainerInterface::class);
        $container->method('get')->willReturn($hostLogger);

        $provider = new HelloMetadataProvider();
        $provider->configure(['greeting' => '']);
        $this->assertSame([], $hostLogger->records);

        $provider->onEnable($container);
        $provider->configure(['greeting' => 42]);

        $this->assertSame(LogLevel::WARNING, $this->singleDiagnostic($hostLogger)['level']);
    }

    public function test_on_enable_degrades_to_a_null_logger_when_the_container_has_none(): void
    {
        // A sparse container must degrade, never throw: the loader wraps
        // onEnable() in a catch that turns any throw into a
        // PluginEnableException, which would fail the enable over a missing
        // diagnostic sink. Surviving the call is the assertion; the sink
        // staying a NullLogger is the proof the fallback ran.
        $container = $this->createStub(ContainerInterface::class);
        $container->method('get')->willThrowException(new \RuntimeException('container has no logger'));

        $provider = new HelloMetadataProvider();
        $provider->onEnable($container);

        $this->assertInstanceOf(NullLogger::class, $this->sinkOf($provider));
    }

    public function test_on_enable_ignores_a_container_value_that_is_not_a_logger(): void
    {
        // The `instanceof` half of the idiom: a container that answers the
        // well-known id with something else must not be installed as the
        // sink — the next configure() would call log() on it.
        $container = $this->createStub(ContainerInterface::class);
        $container->method('get')->willReturn(new \stdClass());

        $provider = new HelloMetadataProvider();
        $provider->onEnable($container);

        $this->assertInstanceOf(NullLogger::class, $this->sinkOf($provider));
    }

    public function test_the_constructor_logger_survives_the_container_pull(): void
    {
        // The `instanceof NullLogger` guard on the pull: a logger injected
        // through the constructor is the caller's choice and enablement
        // must not overwrite it with the host's.
        $injected = new RecordingLogger();
        $hostLogger = new RecordingLogger();
        $container = $this->createStub(ContainerInterface::class);
        $container->method('get')->willReturn($hostLogger);

        $provider = new HelloMetadataProvider(logger: $injected);
        $provider->onEnable($container);
        $provider->configure(['greeting' => null]);

        $this->assertCount(1, $injected->records);
        $this->assertSame([], $hostLogger->records);
    }

    /**
     * The provider's live PSR-3 sink.
     *
     * Read through reflection because the property is private by design —
     * the seam is the constructor parameter and the container pull, not a
     * public handle a test could swap behind src's back.
     */
    private function sinkOf(HelloMetadataProvider $provider): LoggerInterface
    {
        $sink = (new ReflectionProperty(HelloMetadataProvider::class, 'logger'))->getValue($provider);

        $this->assertInstanceOf(LoggerInterface::class, $sink);

        return $sink;
    }
}

/**
 * Recording wrapper for the loader's enable ceremony.
 *
 * Holds a real {@see HelloMetadataProvider} and forwards both halves of
 * the entry contract the host drives on enable —
 * {@see ConfigurableInterface::configure()} then
 * {@see LifecycleInterface::onEnable()} — to it, writing down the order
 * the calls actually arrived in and what the real entry answered when
 * onEnable() ran. It owns no settings of its own: the absorb rule lives
 * in src, so the value it records is a claim about the provider that the
 * wrapper can get wrong, which is what makes the pin in
 * {@see HelloMetadataProviderTest::test_recording_entry_observes_configure_before_on_enable()}
 * falsifiable. Finding example-035 retired the earlier shape of this
 * class, which kept its own copy of the greeting and reported on that —
 * a self-report no test consuming it could contradict.
 *
 * Scope, stated honestly: the call order is still the wrapper's own
 * bookkeeping, since nothing outside it can see the calls. The control
 * rows of that test price a lie about it — a wrapper that hardcoded
 * `['configure', 'onEnable']` fails the configure-less row — and the
 * greeting it records is read back from the real object rather than from
 * the argument it was handed, so src's absorb rule is what the pin
 * actually exercises.
 *
 * @copyright 2026 Joe Huss <detain@interserver.net>
 * @license   MIT
 */
final class RecordingEntry implements ConfigurableInterface, LifecycleInterface
{
    /**
     * @var list<string>
     */
    public array $callOrder = [];

    /**
     * What the real entry reported through `getDetails()` at the moment
     * `onEnable()` ran, or `[]` before that.
     *
     * @var array<string, mixed>
     */
    public array $greetingAtEnable = [];

    public function __construct(private readonly HelloMetadataProvider $provider)
    {
    }

    public function configure(array $settings): void
    {
        $this->callOrder[] = 'configure';

        $this->provider->configure($settings);
    }

    public function onEnable(ContainerInterface $container): void
    {
        $this->callOrder[] = 'onEnable';

        // Snapshot from the real entry at the point the host would rely on
        // the settings — whatever src's absorb rule settled on, never what
        // this wrapper was asked to absorb.
        $this->greetingAtEnable = $this->provider->getDetails(HelloMetadataProvider::FIXTURE_ID);
    }

    public function onDisable(): void
    {
        $this->callOrder[] = 'onDisable';

        $this->provider->onDisable();
    }

    /**
     * @return array<class-string, string|callable>
     */
    public function subscribedEvents(): array
    {
        return [];
    }
}

/**
 * Recording PSR-3 double for the `configure()` diagnostics.
 *
 * Writes down every record it is handed — level, message, context — so the
 * pins assert on data instead of scraping a byte channel: that is what makes
 * the level itself (debug for an absent key, warning for an unusable value)
 * an assertable fact rather than a prefix inside a string. A non-string
 * level means the double was driven off-contract, so it fails loudly instead
 * of laundering mixed through a cast.
 *
 * @copyright 2026 Joe Huss <detain@interserver.net>
 * @license   MIT
 */
final class RecordingLogger extends AbstractLogger
{
    /**
     * @var list<array{level: string, message: string, context: array<mixed>}>
     */
    public array $records = [];

    /**
     * @param mixed        $level
     * @param array<mixed> $context
     */
    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $this->records[] = [
            'level' => is_string($level)
                ? $level
                : throw new \InvalidArgumentException('expected a string LogLevel, got ' . get_debug_type($level)),
            'message' => (string) $message,
            'context' => $context,
        ];
    }
}
