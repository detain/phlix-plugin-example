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
 * ## The configure() diagnostic pins and PHPUnit's error_log channel
 *
 * `HelloMetadataProvider::configure()` reports an absent or unusable
 * `greeting` through `error_log()`. PHPUnit 12.x redirects `error_log()`
 * into a per-test capture tmpfile — the same version-specific side
 * channel the older `expectOutputRegex()` pins leaned on, which is why
 * they were fragile: a change to that capture in 13.x (the ceiling the
 * phpunit constraint rides) would have turned real behavioral pins into
 * venue noise, with nothing on disk explaining why these tests were
 * special. These pins no longer rely on it.
 * {@see self::captureConfigureDiagnostic()} re-points `error_log()` at a
 * private handle for the duration of the call and restores the previous
 * ini value in a `finally`, so the assertions read the emitted bytes
 * directly — which is what lets the "never the value itself" privacy
 * promise be enforced as a negative assertion rather than a shape match.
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
        $provider = new HelloMetadataProvider();

        // No `greeting` key at all — the first-boot state that must be told
        // apart from an unusable value: the diagnostic says "not provided",
        // never the alarming "unusable" wording.
        $diagnostic = $this->captureConfigureDiagnostic(
            $provider,
            ['api_key' => 'not-a-greeting', 'timeout' => 5],
        );

        $this->assertMatchesRegularExpression(
            '/^' . preg_quote(HelloMetadataProvider::SOURCE_NAME, '/')
            . ': debug: greeting setting not provided — keeping previous value$/',
            $diagnostic,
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
        $provider = new HelloMetadataProvider();

        // Absence is benign, so the diagnostic says "not provided" instead
        // of the "unusable" wording that belongs to a present-but-bad value.
        $diagnostic = $this->captureConfigureDiagnostic($provider, $settings);

        $this->assertMatchesRegularExpression(
            '/^' . preg_quote(HelloMetadataProvider::SOURCE_NAME, '/')
            . ': debug: greeting setting not provided — keeping previous value$/',
            $diagnostic,
        );
        $this->assertStringNotContainsString('unusable', $diagnostic);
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
        $provider = new HelloMetadataProvider();

        $diagnostic = $this->captureConfigureDiagnostic($provider, $settings);

        // Present but unusable is the warning shape: the key name, the
        // received type, and nothing else.
        $this->assertMatchesRegularExpression(
            '/^' . preg_quote(HelloMetadataProvider::SOURCE_NAME, '/')
            . ': warning: unusable greeting setting \(type=.+\) — keeping previous value$/',
            $diagnostic,
        );
        $this->assertDiagnosticCarriesNoSettingValue($diagnostic, $renderedValue);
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
        $provider = new HelloMetadataProvider();

        // The valid delivery is silent — capture it to prove nothing leaks
        // onto the diagnostic channel while the greeting is being applied.
        $accepted = $this->captureConfigureDiagnostic($provider, ['greeting' => 'Bonjour, Monde']);
        $this->assertSame('', $accepted);

        $diagnostic = $this->captureConfigureDiagnostic($provider, $settings);

        $this->assertMatchesRegularExpression(
            '/^' . preg_quote(HelloMetadataProvider::SOURCE_NAME, '/')
            . ': warning: unusable greeting setting \(type=.+\) — keeping previous value$/',
            $diagnostic,
        );
        $this->assertDiagnosticCarriesNoSettingValue($diagnostic, $renderedValue);
        $this->assertSame(['title' => 'Bonjour, Monde'], $provider->getDetails('hello'));
    }

    /**
     * Call `configure()` with `error_log()` redirected into a private
     * capture file and return the diagnostic line it emitted, stripped of
     * the timestamp prefix PHP adds when the target is a file.
     *
     * Reading the bytes directly (instead of matching them against
     * `expectOutputRegex()`) is what makes the privacy promise below
     * assertable, and it takes these pins off PHPUnit's version-specific
     * error_log-to-output capture — see the class docblock. It is also the
     * only way a test can drive an unusable `greeting` at all: the line
     * src writes is emitted output, and an uncaptured one makes the test
     * risky under `beStrictAboutOutputDuringTests`.
     *
     * The seam is the interface, not the class, so a recording wrapper can
     * be driven through it exactly as the real entry is.
     *
     * @param array<string, mixed> $settings
     */
    private function captureConfigureDiagnostic(ConfigurableInterface $entry, array $settings): string
    {
        $capturePath = tempnam(sys_get_temp_dir(), 'phlix-diag-');
        $this->assertIsString($capturePath);

        $previousTarget = ini_set('error_log', $capturePath);

        try {
            $entry->configure($settings);

            $captured = file_get_contents($capturePath);
        } finally {
            if (is_string($previousTarget)) {
                ini_set('error_log', $previousTarget);
            }

            @unlink($capturePath);
        }

        $this->assertIsString($captured);

        return (string) preg_replace('/^\[[^\]]*\] /', '', trim($captured));
    }

    /**
     * The teeth of the "never the value itself" promise: no fragment of the
     * injected setting value may appear in the emitted line. A fork that
     * "fixes" the diagnostic to print the value — which the README's
     * **Settings & secrets** rule forbids because the same seam carries real
     * API keys — reddens this pin instead of shipping the leak.
     *
     * Fragments start at three characters: a one- or two-character probe
     * would collide with ordinary prose in the message ('r' from 'previous')
     * and convict honest text. The whole value is always probed, however
     * short it renders.
     */
    private function assertDiagnosticCarriesNoSettingValue(string $diagnostic, string $renderedValue): void
    {
        // An array interpolated into a string becomes 'Array' — what a
        // value-printing "fix" would emit for the list-of-strings row.
        $this->assertStringNotContainsString('Array', $diagnostic);

        $length = strlen($renderedValue);
        if ($length === 0) {
            return;
        }

        for ($fragment = $length; $fragment >= min(3, $length); $fragment--) {
            for ($offset = 0; $offset + $fragment <= $length; $offset++) {
                $this->assertStringNotContainsString(substr($renderedValue, $offset, $fragment), $diagnostic);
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
        $rejected = new HelloMetadataProvider();
        $entry = new RecordingEntry($rejected);

        // src logs the drop, so the call goes through the capture handle —
        // the returned line is also the proof the guard really ran.
        $diagnostic = $this->captureConfigureDiagnostic($entry, ['greeting' => '']);

        $this->assertStringContainsString('unusable greeting setting', $diagnostic);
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
        // reference's onEnable() is a documented no-op that never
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
