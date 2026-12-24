<?php

/**
 * Executed idempotency leg for scripts/add-headers.php.
 *
 * @copyright 2026 Joe Huss <detain@interserver.net>
 * @license   MIT
 */

declare(strict_types=1);

namespace Phlix\PluginExample\Tests;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * S-example-010 — the "idempotent" law of the header tool, verified by
 * execution instead of asserted in prose (findings example-031, -032,
 * -037, -047).
 *
 * Every fork runs `scripts/add-headers.php`, and until this file nothing
 * in the estate ever executed it: the double-period fallback (example-031)
 * rode through unnoticed precisely because the law "a second run must
 * produce no diff" lived only in docblocks and .claude/rules.
 *
 * What is pinned, and why each half exists:
 *
 *  1. **The tool runs twice on a /tmp copy and the second run is a
 *     no-diff** ({@see testSecondRunOfTheScriptProducesNoDiff()}). The
 *     script resolves its repo root from `__DIR__`, so the fixture copies
 *     the script into the /tmp repo and runs it there — the same shape a
 *     fork's checkout takes.
 *  2. **Headers are valid after the run** ({@see testFirstRunStampsEveryUnmappedFile()})
 *     — docblock present, `@copyright` and `@license   MIT` lines, and no
 *     doubled period anywhere (the example-031 regression).
 *  3. **The leg has teeth** ({@see testPlantedHeaderCorruptionIsCaught()})
 *     — a planted 'file..' header reddens the validator this suite uses,
 *     so a green leg is evidence, not ceremony.
 *  4. **A failed write exits non-zero naming the path**
 *     ({@see testAFailedWriteExitsNonZeroNamingThePath()}) — example-032:
 *     `file_put_contents()` was unchecked, so a read-only file printed
 *     `ADDED` and exited 0, silently breaking the idempotency workflow.
 *  5. **The description map stays teaching material**
 *     ({@see testDescriptionMapEntriesAreInformative()},
 *     {@see testDescriptionMapIsAligned()}) — example-047: no entry may
 *     be a title-case restatement of its own filename, and the `=>`
 *     columns must line up.
 *
 * @internal
 */
final class AddHeadersIdempotencyTest extends TestCase
{
    private const SCRIPT = __DIR__ . '/../scripts/add-headers.php';

    private const COPYRIGHT_LINE = '@copyright 2026 Joe Huss <detain@interserver.net>';

    /** @var list<string> fixture repo dirs to remove in tearDown */
    private array $fixtures = [];

    protected function tearDown(): void
    {
        foreach ($this->fixtures as $dir) {
            $this->removeTree($dir);
        }

        $this->fixtures = [];

        parent::tearDown();
    }

    // -----------------------------------------------------------------------
    // 1+2. The tool runs on a copy, stamps valid headers, and is a no-diff
    //      on the second pass.
    // -----------------------------------------------------------------------

    public function testFirstRunStampsEveryUnmappedFile(): void
    {
        $repo = $this->fixtureRepo();

        $run = $this->runScript($repo);

        self::assertSame(0, $run['exit'], 'first run must exit 0 — output: ' . $run['output']);
        self::assertStringContainsString('3 file(s) updated', $run['output']);
        self::assertStringContainsString('2 already had copyright', $run['output']);

        foreach (['src/Widget.php', 'src/Helper.php', 'tests/WidgetTest.php'] as $relative) {
            $content = (string) file_get_contents($repo . '/' . $relative);

            self::assertSame(
                [],
                $this->headerProblems($content),
                'stamped header of ' . $relative . ' must be valid: ' . $content,
            );
        }
    }

    public function testUnmappedFilesGetSinglePeriodHeaders(): void
    {
        $repo = $this->fixtureRepo();

        self::assertSame(0, $this->runScript($repo)['exit']);

        // src/Helper.php has no namespace and no class — it takes the
        // 'Phlix plugin source file.' fallback that used to ship as
        // 'Phlix plugin source file..' (example-031).
        $fallback = (string) file_get_contents($repo . '/src/Helper.php');
        self::assertStringContainsString(' * Phlix plugin source file.', $fallback);
        self::assertStringNotContainsString('file..', $fallback);

        // src/Widget.php takes the namespace-derived description — the last
        // segment of `namespace Phlix\PluginExample;` — same single-period rule.
        $derived = (string) file_get_contents($repo . '/src/Widget.php');
        self::assertStringContainsString(' * Phlix plugin component: PluginExample.', $derived);
        self::assertStringNotContainsString('PluginExample..', $derived);
    }

    public function testSecondRunOfTheScriptProducesNoDiff(): void
    {
        $repo = $this->fixtureRepo();

        self::assertSame(0, $this->runScript($repo)['exit'], 'first run must succeed');
        $afterFirst = $this->snapshot($repo);

        $second = $this->runScript($repo);
        self::assertSame(0, $second['exit'], 'second run must exit 0 — output: ' . $second['output']);
        self::assertStringContainsString('0 file(s) updated', $second['output']);

        self::assertSame(
            $afterFirst,
            $this->snapshot($repo),
            'the idempotency law: a second run must leave every byte identical',
        );
    }

    // -----------------------------------------------------------------------
    // 3. The leg can go red — planted corruption must be caught.
    // -----------------------------------------------------------------------

    public function testPlantedHeaderCorruptionIsCaught(): void
    {
        $repo = $this->fixtureRepo();

        self::assertSame(0, $this->runScript($repo)['exit']);

        $path = $repo . '/src/Widget.php';
        $clean = (string) file_get_contents($path);

        // Plant exactly the example-031 defect: a doubled period in the
        // description line of an otherwise valid header.
        $corrupt = str_replace(
            ' * Phlix plugin component: PluginExample.',
            ' * Phlix plugin component: PluginExample..',
            $clean,
            $count,
        );
        self::assertSame(1, $count, 'the fixture header must contain the planted target');
        file_put_contents($path, $corrupt);

        self::assertNotSame([], $this->headerProblems((string) file_get_contents($path)));
        self::assertContains('doubled period', $this->headerProblems((string) file_get_contents($path)));

        // And the clean content is genuinely clean — so the non-empty
        // result above is the corruption, not a broken validator.
        self::assertSame([], $this->headerProblems($clean));
    }

    // -----------------------------------------------------------------------
    // 4. A failed write is loud, names the path, and exits non-zero.
    // -----------------------------------------------------------------------

    public function testAFailedWriteExitsNonZeroNamingThePath(): void
    {
        $repo = $this->fixtureRepo();

        $target = $repo . '/src/Widget.php';
        self::assertTrue(chmod($target, 0o444), 'fixture must make src/Widget.php read-only');

        try {
            $run = $this->runScript($repo);

            self::assertSame(1, $run['exit'], 'a refused write must exit non-zero — output: ' . $run['output']);
            self::assertStringContainsString('FAILED src/Widget.php', $run['output']);
            self::assertStringNotContainsString("ADDED src/Widget.php\n", $run['output']);
        } finally {
            chmod($target, 0o644);
        }
    }

    // -----------------------------------------------------------------------
    // 5. The description map is teaching material, not a filename echo.
    // -----------------------------------------------------------------------

    public function testDescriptionMapEntriesAreInformative(): void
    {
        $entries = $this->descriptionMap();

        self::assertNotCount(0, $entries, 'the script must carry a non-empty description map');

        foreach ($entries as $path => $description) {
            self::assertNotSame(
                $this->titleCasedBasename($path),
                $description,
                'description map entry for ' . $path . ' is a title-case restatement of the '
                . 'filename — the map is the canonical example a forker edits, so each entry '
                . 'must say what the file does.',
            );
            self::assertNotSame(
                '',
                trim($description),
                'description map entry for ' . $path . ' is empty.',
            );
        }
    }

    public function testDescriptionMapIsAligned(): void
    {
        $source = (string) file_get_contents(self::SCRIPT);

        self::assertSame(
            1,
            preg_match('/^\\$descriptions = \\[\n(.*?)\\n\\];$/ms', $source, $block),
            'the description map must be a single literal array block in the script.',
        );

        $body = $block[1] ?? '';
        self::assertNotSame('', $body, 'the map block capture was empty — the pin below would be vacuous.');

        $columns = [];
        foreach (explode("\n", $body) as $line) {
            $position = strpos($line, '=>');
            if ($position !== false) {
                $columns[] = $position;
            }
        }

        if ($columns === []) {
            self::fail('no => lines found inside the description map block.');
        }

        self::assertSame(
            [min($columns)],
            array_values(array_unique($columns)),
            'every => in the description map must sit at the same column — the map is the '
            . 'shape a forker copies, and one slipped alignment already hid a mispadded key.',
        );
    }

    // -----------------------------------------------------------------------
    // Helpers.
    // -----------------------------------------------------------------------

    /**
     * Build a throwaway repo shaped like the real one: src/, tests/,
     * scripts/, an unmapped file per description path (namespace, class,
     * neither), the script's own copy (already stamped, so it SKIPs
     * itself), and one pre-stamped file.
     */
    private function fixtureRepo(): string
    {
        $dir = sys_get_temp_dir() . '/add-headers-' . bin2hex(random_bytes(6));
        self::assertTrue(mkdir($dir . '/src', 0o700, true), 'fixture src/');
        self::assertTrue(mkdir($dir . '/tests', 0o700, true), 'fixture tests/');
        self::assertTrue(mkdir($dir . '/scripts', 0o700, true), 'fixture scripts/');

        self::assertFileExists(self::SCRIPT);
        self::assertTrue(
            copy(self::SCRIPT, $dir . '/scripts/add-headers.php'),
            'the fixture must run the real script from inside the copy — the script '
            . 'resolves its repo root from __DIR__',
        );

        file_put_contents(
            $dir . '/src/Widget.php',
            "<?php\n\nnamespace Phlix\\PluginExample;\n\nfinal class Widget\n{\n}\n",
        );
        file_put_contents(
            $dir . '/src/Helper.php',
            "<?php\n\nfunction helper(): void\n{\n}\n",
        );
        file_put_contents(
            $dir . '/tests/WidgetTest.php',
            "<?php\n\nnamespace Phlix\\PluginExample\\Tests;\n\nfinal class WidgetTest\n{\n}\n",
        );
        $already = implode("\n", [
            '<?php',
            '',
            '/**',
            ' * Pre-stamped file.',
            ' *',
            ' * ' . self::COPYRIGHT_LINE,
            ' * @license   MIT',
            ' */',
            '',
            'declare(strict_types=1);',
            '',
        ]);
        file_put_contents($dir . '/scripts/already.php', $already);

        $this->fixtures[] = $dir;

        return $dir;
    }

    /**
     * Run the fixture's copy of the script and capture merged output.
     *
     * @return array{exit: int, output: string}
     */
    private function runScript(string $repoDir): array
    {
        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $pipes       = [];
        $process     = proc_open(
            ['php', $repoDir . '/scripts/add-headers.php'],
            $descriptors,
            $pipes,
            $repoDir,
        );

        self::assertNotFalse($process, 'could not start the header script');

        fclose($pipes[0]);
        $stdout = (string) stream_get_contents($pipes[1]);
        $stderr = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return ['exit' => proc_close($process), 'output' => $stdout . $stderr];
    }

    /**
     * Every problem with a stamped file's header, empty when it is valid:
     * missing/leading docblock, missing copyright or license line, or a
     * doubled period (the example-031 defect class).
     *
     * @return list<string>
     */
    private function headerProblems(string $content): array
    {
        $problems = [];

        if (preg_match('/\A<\?php\n\n(\/\*\*.*?\*\/)/s', $content, $doc) !== 1) {
            return ['missing file docblock immediately after the open tag'];
        }

        if (!str_contains($doc[1], self::COPYRIGHT_LINE)) {
            $problems[] = 'missing @copyright line';
        }

        if (!str_contains($doc[1], '@license   MIT')) {
            $problems[] = 'missing @license   MIT line';
        }

        if (str_contains($doc[1], '..')) {
            $problems[] = 'doubled period';
        }

        return $problems;
    }

    /**
     * Relative path => content of every PHP file under the fixture's
     * src/, tests/ and scripts/ — the diff basis for the no-diff law.
     *
     * @return array<string, string>
     */
    private function snapshot(string $repoDir): array
    {
        $files = [];

        foreach (['src', 'tests', 'scripts'] as $sub) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($repoDir . '/' . $sub, RecursiveDirectoryIterator::SKIP_DOTS),
            );

            foreach ($iterator as $node) {
                if (!$node instanceof \SplFileInfo) {
                    continue;
                }
                if (!$node->isFile() || $node->getExtension() !== 'php') {
                    continue;
                }

                $files[substr($node->getPathname(), strlen($repoDir) + 1)] =
                    (string) file_get_contents($node->getPathname());
            }
        }

        ksort($files);

        return $files;
    }

    /**
     * The $descriptions map parsed out of the real script source.
     *
     * @return array<string, string>
     */
    private function descriptionMap(): array
    {
        $source = (string) file_get_contents(self::SCRIPT);

        self::assertSame(
            1,
            preg_match('/^\\$descriptions = \\[\n(.*?)\n\\];$/ms', $source, $block),
            'the script must carry a single literal $descriptions block.',
        );

        $body = $block[1] ?? '';
        self::assertNotSame('', $body, 'the map block capture was empty — the pins below would be vacuous.');

        $entries = [];
        $pairs = [];
        $matched = preg_match_all("/^\\s*'([^']+)'\\s+=> '([^']*)',$/m", $body, $pairs);
        $lines = array_filter(
            explode("\n", $body),
            static fn (string $line): bool => str_contains($line, '=>'),
        );

        self::assertSame(
            count($lines),
            $matched,
            'every description map entry must be a single-quoted path => single-quoted string '
            . 'on one line — an entry the parser misses is an entry the informativeness pin '
            . 'below never checks.',
        );

        foreach ($pairs[1] as $index => $path) {
            $entries[(string) $path] = (string) $pairs[2][$index];
        }

        return $entries;
    }

    /**
     * 'tests/SecurityAuditCheckTest.php' => 'Security Audit Check Test' —
     * the exact shape example-047 calls a filename restatement.
     */
    private function titleCasedBasename(string $path): string
    {
        $stem = basename($path, '.php');
        $spaced = preg_replace('/(?<!^)(?=[A-Z])/', ' ', $stem);

        return implode(' ', array_map(
            static fn (string $w): string => ucfirst(strtolower($w)),
            preg_split('/ +/', (string) $spaced) ?: [],
        ));
    }

    private function removeTree(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($iterator as $node) {
            if (!$node instanceof \SplFileInfo) {
                continue;
            }

            if ($node->isDir()) {
                rmdir($node->getPathname());
            } else {
                chmod($node->getPathname(), 0o644);
                unlink($node->getPathname());
            }
        }

        rmdir($dir);
    }
}
