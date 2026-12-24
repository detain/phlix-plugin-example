<?php

/**
 * Idempotent copyright-header insertion script for phlix-plugin-example.
 *
 * Finds all PHP files under src/, tests/ and scripts/ — excluding vendor/,
 * .git/, generated/, node_modules/ and .phpunit.cache/ — that do not yet
 * carry the @copyright 2026 Joe Huss <detain@interserver.net> line, and
 * inserts a file-level docblock in the required format.
 *
 * Run: php scripts/add-headers.php
 * Run again to verify idempotency (second run = no diff). The law is
 * executed, not asserted: tests/AddHeadersIdempotencyTest.php runs this
 * script twice on a /tmp copy, demands an empty diff and valid headers,
 * and pins the fallback path to a single-period description.
 *
 * @copyright 2026 Joe Huss <detain@interserver.net>
 * @license   MIT
 */

declare(strict_types=1);

$repoRoot = __DIR__ . '/..';
$copyrightLine = '@copyright 2026 Joe Huss <detain@interserver.net>';
$headerTemplate = <<<'PHPBLOCK'

/**
 * <one-line description>.
 *
 * @copyright 2026 Joe Huss <detain@interserver.net>
 * @license   MIT
 */
PHPBLOCK;

// One-line descriptions per file (best-effort; an empty description is acceptable
// per the repo's own header convention — see AGENTS.md "Conventions": every file
// carries a @copyright/@license docblock, the description line is advisory).
$descriptions = [
    'src/HelloMetadataProvider.php'          => 'Reference metadata-provider plugin for Phlix',
    'tests/HelloMetadataProviderTest.php'    => 'Behavioral pins for HelloMetadataProvider',
    'tests/bootstrap.php'                    => 'Test bootstrap for the plugin PHPUnit suite',
    'tests/ManifestContractTest.php'         => 'Manifest-to-contract pins for the reference plugin',
    'tests/SecurityAuditCheckTest.php'       => 'Guard tests that execute the composer-audit gate script',
    'tests/AddHeadersIdempotencyTest.php'    => 'Executed idempotency leg for this very script',
    'scripts/add-headers.php'                => 'Idempotent @copyright/@license header insertion tool',
    'scripts/security-audit-check.php'       => 'Whole-lock composer audit gate: labels, floors, blocks',
];

$changed = 0;
$skipped = 0;

// Containment anchor (S-example-22 / phlix-example-034): realpath() resolves
// the '..' segment in $repoRoot so every collected path can be checked against
// a clean absolute prefix. A repo root that cannot be resolved is fatal — the
// script would have no basis on which to decide containment.
$repoReal = realpath($repoRoot);
if ($repoReal === false) {
    throw new RuntimeException("Cannot resolve repo root {$repoRoot} — aborting before any file is read.");
}

foreach (getPHPFiles($repoRoot) as $file) {
    $relativePath = substr($file, strlen($repoRoot) + 1);

    // Refuse symlinks and any path whose realpath leaves the repo root
    // (S-example-22 / phlix-example-034): the enumeration can surface a symlink
    // whose target lives outside the plugin, and writing a header through it
    // would modify files this tool does not own. Guard before the first read so
    // nothing outside the project root is ever opened.
    $realFile = realpath($file);
    if (is_link($file) || $realFile === false || !str_starts_with($realFile, $repoReal . DIRECTORY_SEPARATOR)) {
        echo "SKIP  {$relativePath}  (symlink or outside repo root — refusing)\n";
        $skipped++;
        continue;
    }

    // Skip files that already carry the copyright line.
    $content = readFileOrFail($file);
    if (str_contains($content, $copyrightLine)) {
        echo "SKIP  {$relativePath}  (already has copyright)\n";
        $skipped++;
        continue;
    }

    // Build the specific docblock for this file.
    $description = $descriptions[$relativePath] ?? inferDescription($content);
    $docblock = str_replace('<one-line description>.', rtrim($description, '.') . '.', $headerTemplate);

    // Insert after <?php, preserving existing content.
    if (preg_match('/^<\?php\r?\n?/', $content, $openMatch)) {
        $afterOpenTag = substr($content, strlen($openMatch[0]));
        $newContent = "<?php\n" . $docblock . "\n" . $afterOpenTag;
    } else {
        // Fallback: prepend.
        $newContent = "<?php\n" . $docblock . "\n" . $content;
    }

    $written = file_put_contents($file, $newContent);
    if ($written === false || $written !== strlen($newContent)) {
        fwrite(STDERR, "FAILED {$relativePath} — header write failed on {$realFile}; aborting non-zero.\n");
        exit(1);
    }
    echo "ADDED {$relativePath}\n";
    $changed++;
}

echo "\nDone. {$changed} file(s) updated, {$skipped} already had copyright.\n";

/**
 * Recursively collect all .php files under src/, tests/ and scripts/, excluding
 * vendor/, .git/, generated/, node_modules/ and .phpunit.cache/.
 *
 * @return list<string> Absolute file paths.
 */
function getPHPFiles(string $repoRoot): array
{
    // Scope decision (S-example-21): scripts/ is covered, not exempt — the tool
    // must wear the same header convention it enforces, and AGENTS.md already
    // treats scripts/ as a first-class gate path (phpstan + phpcs). Scripts
    // added by later steps (e.g. the upcoming S-24 files) are stamped too;
    // every current script already carries the line, so the next run is a
    // no-diff SKIP across the wider scope.
    $dirs = ['src', 'tests', 'scripts'];
    $excludes = ['vendor', '.git', 'generated', 'node_modules', '.phpunit.cache'];

    $files = [];
    foreach ($dirs as $dir) {
        $path = $repoRoot . '/' . $dir;
        if (!is_dir($path)) {
            continue;
        }
        collect($path, $files, $excludes);
    }

    sort($files);
    return $files;
}

/**
 * Collect .php files under $dir, pruning directories in $excludes.
 *
 * @param list<string> $files    Sink: absolute file paths are appended.
 * @param list<string> $excludes Directory basenames that are never descended.
 *
 * @return void
 */
function collect(string $dir, array &$files, array $excludes): void
{
    $directory = new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS);

    // RecursiveCallbackFilterIterator is the only SPL idiom that actually
    // prunes traversal: returning false for a directory stops the iterator
    // descending into it. Alternatives do not prune — setFlags(CATCH_GET_CHILD)
    // only swallows child-iteration exceptions, and `continue` on the
    // directory node does not stop SELF_FIRST recursion — so the filter is
    // load-bearing here.
    $pruned = new RecursiveCallbackFilterIterator(
        $directory,
        static function (\SplFileInfo $node) use ($excludes): bool {
            return ! ($node->isDir() && in_array($node->getBasename(), $excludes, true));
        }
    );

    $iterator = new RecursiveIteratorIterator($pruned, RecursiveIteratorIterator::SELF_FIRST);

    foreach ($iterator as $node) {
        if (!$node instanceof \SplFileInfo) {
            continue;
        }
        if (!$node->isFile() || $node->getExtension() !== 'php') {
            continue;
        }
        $files[] = $node->getPathname();
    }
}

/**
 * Read a file or fail loudly — the script never continues on a partial read.
 *
 * @throws RuntimeException When the file cannot be read.
 */
function readFileOrFail(string $file): string
{
    $content = file_get_contents($file);
    if ($content === false) {
        throw new RuntimeException("Cannot read {$file} — aborting before any header is written.");
    }

    return $content;
}

/**
 * Best-effort one-line description derived from the file content the caller
 * already read. Taking the content directly keeps the script single-read
 * (S-example-22 / phlix-example-039): each PHP file is opened exactly once and
 * the former vestigial path parameters are gone.
 */
function inferDescription(string $content): string
{
    // Try to extract namespace or class name.
    if (preg_match('/^namespace\s+([^;]+);/m', $content, $nsMatch)) {
        $parts = explode('\\', $nsMatch[1]);
        $last = end($parts);
        if ($last !== '') {
            return 'Phlix plugin component: ' . $last;
        }
    }

    if (preg_match('/(?:final\s+)?class\s+(\S+)/', $content, $classMatch)) {
        return 'Phlix plugin component: ' . $classMatch[1];
    }

    return 'Phlix plugin source file.';
}
