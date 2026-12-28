<?php

/**
 * S246 — give this repository a security audit gate that covers the WHOLE lock,
 * states the corpus it examined, and is capable of failing.
 *
 * ## The defect this closes, measured 2026-08-06
 *
 * This repository had **no security audit gate at all**. Nothing in CI ever
 * asked whether a locked dependency carried a published advisory, so the answer
 * was never wrong — it was never given.
 *
 * On 2026-08-06 a HIGH advisory landed against `squizlabs/php_codesniffer` —
 * CVE-2026-67434, OS command injection, GHSA-hmqg-cxww-wqhq, affecting
 * `<3.13.6` and `>=4.0.0,<4.0.2`. Across the estate only phlix-server went red,
 * because only phlix-server audited its development dependencies. Everywhere
 * else the advisory was simply invisible, and "invisible" is indistinguishable
 * from "clean".
 *
 * A gate that silently covers half its subject is worse than no gate, because it
 * is read as evidence.
 *
 * ## The policy: audit EVERYTHING, and block on everything
 *
 * The two honest shapes were (a) audit everything and fix promptly, or (b) audit
 * runtime dependencies as blocking and development dependencies as a separate,
 * clearly-labelled non-blocking report. **This gate implements (a)**, the same
 * policy phlix-hub adopted under S246 (PR #217):
 *
 *  1. **A dev dependency is not a safe dependency.** The advisory that exposed
 *     this hole is command injection in a linter that CI runs, in a checkout,
 *     against pull-request-authored content. The developer workstation and the
 *     CI runner are exactly the machines that hold the signing keys and the
 *     deploy credentials. "It does not ship" is not the same as "it cannot hurt
 *     you".
 *  2. **Every advisory here is labelled with its scope.** The report prints
 *     `[require]` or `[require-dev]` against each affected package, so a reader
 *     can tell in one glance whether production is exposed or only the toolchain
 *     is. Option (b) buys that same information at the price of a second,
 *     non-blocking channel that nobody reads.
 *  3. **There is a recorded escape hatch.** An advisory that genuinely cannot be
 *     actioned is acknowledged in `composer.json` under `config.audit.ignore`
 *     with a written reason, which this script then reports as a loud IGNORED
 *     notice. That is an explicit, reviewable, in-repo decision — the opposite
 *     of a flag that quietly excludes most of the lock. The reason is enforced,
 *     not requested: composer surfaces it to the payload as `ignoreReason`, and
 *     an ignored advisory carrying none is an unrecorded decision, so it blocks.
 *     A doctrine policed only by prose is inherited unpoliced by every fork of
 *     this template.
 *
 * There is deliberately **no baseline file and no ignore list in this script**.
 * The only way to pass an advisory is to fix it or to acknowledge it in
 * `composer.json`, where it is committed, diffed and reviewed.
 *
 * ## Blocking vs advisory
 *
 * `composer audit` returns one exit code for several very different findings, so
 * the verdict here is computed from `--format=json` rather than inherited from
 * `$?`:
 *
 * | finding                       | verdict                                   |
 * | ----------------------------- | ----------------------------------------- |
 * | security advisory (any scope) | **BLOCKING** — exit 1                     |
 * | abandoned package             | ADVISORY — loud `::warning::`, exit 0     |
 * | advisory ignored via config   | ADVISORY — loud `::notice::`, exit 0      |
 * |   ... with no written reason  | **BLOCKING** — exit 1 (S-example-012)     |
 * | unreachable advisory repo     | **BLOCKING** — exit 1 (audited nothing)   |
 * | missing / unparseable JSON    | **BLOCKING** — exit 1                     |
 * | corpus below its floor        | **BLOCKING** — exit 1 (audited too little)|
 * | composer absent or < 2.7      | **BLOCKING** — exit 1                     |
 * | payload with no audit envelope| **BLOCKING** — exit 1 (not an audit)  |
 *
 * Abandonment is not a vulnerability and is usually unfixable from this repo, so
 * it warns rather than blocks: a gate that goes red for a reason nobody here can
 * act on gets switched off, and that is precisely how blind gates come to exist.
 * The unreachable-repository row is the same rule as the corpus floor — a gate
 * that could not measure must fail, never report success.
 *
 * ## The corpus, and why it is printed
 *
 * `composer audit` never says how many packages it looked at, and "inspected
 * zero files" is the commonest false pass in this estate: it looks exactly like
 * a clean run. So this script counts the audited set out of `composer.lock`
 * itself and prints it — total, `require`, and `require-dev` — then refuses to
 * pass if either the total or the dev half falls below its floor. The dev floor
 * is the specific anti-regression for S246: if `--no-dev` ever appears, or
 * `packages-dev` is emptied, the corpus line says so out loud and the gate fails
 * instead of reporting a clean audit of a fraction of the lock.
 *
 * Usage:
 *   php scripts/security-audit-check.php                       # runs composer audit itself
 *   php scripts/security-audit-check.php audit.json            # reads a captured payload
 *   php scripts/security-audit-check.php audit.json other.lock # ...against another lock
 *
 * The optional arguments exist so the guard tests can exercise every verdict
 * offline, without a network round-trip to Packagist.
 *
 * Environment:
 *   COMPOSER_BIN  path to the composer binary (default: `composer` on PATH)
 *
 * Exit codes: 0 = no blocking finding. 1 = a security advisory was found, OR the
 * audit could not run over a credible corpus (which is a failure, not a skip).
 *
 * @package   Phlix\PluginExample
 * @copyright 2026 Joe Huss <detain@interserver.net>
 * @license   MIT
 */

declare(strict_types=1);

/**
 * The oldest composer whose audit verdict this gate can actually read.
 *
 * `composer audit` itself landed in Composer 2.4, but through 2.6 its
 * `--format=json` payload carried only the `advisories` key — nothing that
 * distinguishes "clean audit" from "not an audit". Composer 2.7.0 is the
 * first version to emit the unconditional {@see ABANDONED_FIELD} envelope
 * marker, and the reachability key ({@see UNREACHABLE_REPOS_FIELD}) is
 * emitted only when non-empty in every version that has it. Older than
 * 2.7.0 is unusable for this gate's fail-loud doctrine: it cannot measure
 * what it would be asserting.
 */
const MIN_COMPOSER_VERSION = '2.7.0';

/**
 * The composer arguments the audit is invoked with.
 *
 * Declared as a constant so {@see \Phlix\PluginExample\Tests\SecurityAuditCheckTest} can assert the list directly
 * instead of pattern-matching prose — in particular that `--no-dev` is **not**
 * present and `--locked` **is**.
 *
 * `--locked` audits `composer.lock` and needs no `vendor/` at all. That matters:
 * the lock is the committed artifact a pull request actually changes, and
 * Composer 2.10 refuses to *install* packages carrying known advisories
 * (`policy.advisories.block`), so auditing after `composer install` would mean a
 * vulnerable lock died in the solver with an opaque resolution error before the
 * audit ever ran.
 */
const AUDIT_ARGUMENTS = ['audit', '--locked', '--format=json', '--no-interaction'];

/**
 * The key Composer 2.10+ copies onto an ignored-advisory entry when the
 * `config.audit.ignore` rule carried a written reason, and omits entirely when
 * it did not. Declared as a constant so
 * {@see \Phlix\PluginExample\Tests\SecurityAuditCheckTest} can assert the
 * enforcement reads the real payload field rather than pattern-matching prose.
 */
const IGNORE_REASON_FIELD = 'ignoreReason';

/**
 * The payload key carrying the list of advisory repositories the audit could
 * not reach. Composer emits it ONLY when that list is non-empty (verified
 * against the upstream `Auditor` source in every version that has the key,
 * 2.9.0 through 2.10.x), so a clean audit legitimately lacks it. Declared as
 * a constant so
 * {@see \Phlix\PluginExample\Tests\SecurityAuditCheckTest} can pin the
 * enforcement against the real composer output shape rather than a re-typed
 * literal that could drift from the field while both behaviour arms stay
 * green — the same reason {@see IGNORE_REASON_FIELD} exists.
 */
const UNREACHABLE_REPOS_FIELD = 'unreachable-repositories';

/**
 * The payload key composer audit emits UNCONDITIONALLY in `--format=json`
 * from 2.7.0 (verified against the upstream `Auditor` source, 2.7.0 through
 * 2.10.x) — the reason {@see MIN_COMPOSER_VERSION} sits at 2.7.0. It is the
 * envelope marker: with the `advisories` key already proven by
 * {@see decodePayload()}, its presence is what lets the gate read the
 * absence of {@see UNREACHABLE_REPOS_FIELD} as "every repository was
 * reachable" instead of "this is not a composer audit".
 */
const ABANDONED_FIELD = 'abandoned';

/**
 * The S440 estate-census lane token of this repository, declared HERE as
 * well as in the guard suite: the census greps the shipped gate, so the
 * gate itself must carry the identity rather than only its test file.
 * {@see \Phlix\PluginExample\Tests\SecurityAuditCheckTest} pins the two
 * copies against each other and against the slug derived from
 * `plugin.json`, so a fork that renames its manifest but copies the
 * template's token reddens its own suite instead of silently re-asserting
 * this repository's identity in the census. Rotating a fork token means
 * editing this line too.
 */
const LANE_TOKEN = 'S440EXAMPLEGUARDW3Q5';

/**
 * Floor for the total number of locked packages the audit covers.
 *
 * Measured on this repository's committed lock 2026-12-23: 31 packages
 * (5 require + 26 require-dev). The floor sits below that so ordinary
 * dependency pruning does not trip it, while a gutted or half-read lock does.
 * Lowering it is how this gate would be neutered, so a lower value deserves the
 * same scrutiny as deleting the check.
 */
const MIN_AUDITED_PACKAGES = 28;

/**
 * Floor for the `require-dev` half of the corpus.
 *
 * This is the direct anti-regression for S246. `--no-dev` leaves the total
 * looking plausible while silently dropping most of the packages, and a clean
 * audit of a truncated corpus is indistinguishable from a clean audit. Measured
 * on this repository's committed lock 2026-12-23: 26 dev packages.
 */
const MIN_AUDITED_DEV_PACKAGES = 24;

/**
 * Wall-clock ceiling for every child process {@see runProcess()} starts.
 *
 * Both children this gate runs talk to the advisory network or to a terminal
 * that may never answer. The gate's own doctrine is that cannot-measure must
 * fail, never hang — and an unbounded wait hands that verdict to the CI
 * runner's job timeout instead of to this script. 300 seconds is two orders
 * of magnitude above a healthy audit (seconds) and far below the runner's
 * ceiling, so a wedged composer becomes a loud exit-124 failure, not a
 * strangled job.
 */
const PROCESS_TIMEOUT_SECONDS = 300;

/**
 * Grace, in seconds, between SIGTERM and SIGKILL when {@see runProcess()}
 * times out — and the ceiling on waiting for a child that has drained both
 * output streams but still refuses to exit.
 */
const PROCESS_KILL_GRACE_SECONDS = 5;

/**
 * Fold CR/LF inside a workflow-command line into plain spaces.
 *
 * The runner parses `::error::`/`::notice::`/`::warning::` line by line, so a
 * newline inside emitted text terminates the annotation and turns everything
 * after it into independent output lines — an injection primitive for any
 * payload-supplied string, because advisory titles, links, affected-version
 * ranges and repository names all arrive from the audit JSON, not from this
 * repo. Folding both characters at the emit sites keeps every annotation
 * exactly one physical line, whatever the payload carries.
 *
 * @param string $text Raw text about to be emitted as part of a workflow command.
 */
function singleLine(string $text): string
{
    return str_replace(["\r", "\n"], ' ', $text);
}

/**
 * Emit a GitHub Actions error annotation and stop.
 *
 * Annotations go to STDOUT because that is the stream the runner scans for
 * workflow commands. Every emitted line is folded through
 * {@see singleLine()} first: the payload is remote data and a stray CR/LF in
 * it must not be able to mint a second workflow command.
 */
function fail(string $headline, string ...$detail): never
{
    fwrite(STDOUT, '::error::' . singleLine($headline) . "\n");

    foreach ($detail as $line) {
        fwrite(STDOUT, '  ' . singleLine($line) . "\n");
    }

    exit(1);
}

/**
 * Emit a non-blocking annotation. The whole point of this script is that these
 * are VISIBLE rather than swallowed, so they are real workflow commands and not
 * a bare echo.
 *
 * The whole annotation, headline and every detail line, is folded through
 * {@see singleLine()}: the text carried here is advisory data parsed from the
 * audit JSON (titles, links, affected ranges, package names), and a CR/LF in
 * it must not be able to break out of one workflow command into two.
 *
 * @param 'notice'|'warning' $level
 */
function annotate(string $level, string $headline, string ...$detail): void
{
    fwrite(STDOUT, '::' . $level . '::' . singleLine($headline) . "\n");

    foreach ($detail as $line) {
        fwrite(STDOUT, '  ' . singleLine($line) . "\n");
    }
}

/**
 * Run a command without a shell and capture both streams separately.
 *
 * The two output pipes are drained interleaved by a non-blocking
 * stream_select() pump rather than by reading stdout to EOF and stderr after
 * it. A child that fills the stderr pipe buffer (about 64 KiB on Linux) while
 * the parent blocks inside stream_get_contents($pipes[1]) deadlocks: the child
 * can never be scheduled to drain stdout, and the parent never returns from
 * stdout. With one writer and two readers this is latent, but a busy advisory
 * day on a verbose audit run is exactly the shape that grows past a pipe
 * buffer — and a gate that can wedge can never deliver its verdict.
 *
 * Every wait is also bounded: after PROCESS_TIMEOUT_SECONDS of wall clock the
 * child gets SIGTERM while draining continues, and PROCESS_KILL_GRACE_SECONDS
 * after that a SIGKILL. A child that closed both streams but refuses to exit
 * gets the same grace, then a kill. Both paths report exit 124 (the
 * conventional timeout status) with the reason appended to stderr, so callers
 * keep their fail-loud behavior instead of inheriting a silent success — or
 * an infinite hang.
 *
 * @param list<string> $command
 *
 * @return array{stdout: string, stderr: string, exit: int}
 */
function runProcess(array $command): array
{
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $pipes   = [];
    $process = @proc_open($command, $descriptors, $pipes);

    if (!is_resource($process)) {
        return ['stdout' => '', 'stderr' => 'proc_open() failed', 'exit' => 127];
    }

    fclose($pipes[0]);
    unset($pipes[0]);

    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);

    $stdoutStream = $pipes[1];
    $stdout       = '';
    $stderr       = '';

    $deadline = microtime(true) + PROCESS_TIMEOUT_SECONDS;
    $timedOut = false;
    $signalled = false;

    while ($pipes !== []) {
        $remaining = $deadline - microtime(true);

        if ($remaining <= 0.0) {
            if ($signalled) {
                proc_terminate($process, 9);
                break;
            }

            proc_terminate($process);
            $signalled = true;
            $timedOut  = true;
            $deadline  = microtime(true) + PROCESS_KILL_GRACE_SECONDS;
            $remaining = PROCESS_KILL_GRACE_SECONDS;
        }

        $read   = array_values($pipes);
        $except = null;
        $write  = null;
        $second = (int) floor($remaining);
        $micro  = (int) min(999999, max(0, ($remaining - $second) * 1000000));

        if (@stream_select($read, $write, $except, $second, $micro) === false) {
            usleep(1000);

            continue;
        }

        foreach ($read as $stream) {
            $chunk = fread($stream, 65536);

            if ($chunk === false || $chunk === '') {
                if (feof($stream)) {
                    fclose($stream);
                    $key = array_search($stream, $pipes, true);

                    if ($key !== false) {
                        unset($pipes[$key]);
                    }
                }

                continue;
            }

            if ($stream === $stdoutStream) {
                $stdout .= $chunk;
            } else {
                $stderr .= $chunk;
            }
        }
    }

    foreach ($pipes as $stream) {
        if (is_resource($stream)) {
            fclose($stream);
        }
    }

    $hungExit = false;
    $status   = proc_get_status($process);

    if (!$timedOut) {
        $waitUntil = microtime(true) + PROCESS_KILL_GRACE_SECONDS;

        while ($status['running']) {
            if (microtime(true) >= $waitUntil) {
                proc_terminate($process, 9);
                $hungExit = true;
                break;
            }

            usleep(20000);
            $status = proc_get_status($process);
        }

        if (!$hungExit) {
            $exit = (int) $status['exitcode'];
            proc_close($process);

            return ['stdout' => $stdout, 'stderr' => $stderr, 'exit' => $exit];
        }
    }

    if ($status['running']) {
        proc_terminate($process, 9);
    }

    proc_close($process);

    $reason = $hungExit
        ? sprintf(
            'runProcess: child closed its output but was still running %d seconds'
            . ' later and was killed',
            PROCESS_KILL_GRACE_SECONDS,
        )
        : sprintf(
            'runProcess: child exceeded the %d second wall-clock limit and was terminated',
            PROCESS_TIMEOUT_SECONDS,
        );

    if ($stderr !== '') {
        $reason = rtrim($stderr, "\r\n") . "\n" . $reason;
    }

    return ['stdout' => $stdout, 'stderr' => $reason, 'exit' => 124];
}

/**
 * Read the audited corpus out of `composer.lock`.
 *
 * `composer audit --locked` audits exactly `packages` + `packages-dev`, so this
 * is the set the verdict below is a statement about. An unreadable lock is a
 * failed audit, not an empty one.
 *
 * @return array{runtime: array<string, string>, dev: array<string, string>}
 */
function readCorpus(string $lockPath): array
{
    if (!is_file($lockPath)) {
        fail(
            sprintf('composer.lock not found at "%s" — there is nothing to audit.', $lockPath),
            'The audit is over the committed lock; without it the gate has measured nothing.',
        );
    }

    $raw = (string) file_get_contents($lockPath);

    if (trim($raw) === '') {
        fail(sprintf('composer.lock at "%s" is empty.', $lockPath));
    }

    try {
        /** @var mixed $decoded */
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        fail(
            sprintf('composer.lock at "%s" is not parseable JSON.', $lockPath),
            'json_decode: ' . $e->getMessage(),
        );
    }

    if (!is_array($decoded) || !array_key_exists('packages', $decoded)) {
        fail(
            sprintf('composer.lock at "%s" has no "packages" key — this is not a composer lock.', $lockPath),
            'Failing rather than assuming an empty corpus.',
        );
    }

    /** @var array<string, mixed> $decoded */
    return [
        'runtime' => collectPackages($decoded['packages'] ?? []),
        'dev'     => collectPackages($decoded['packages-dev'] ?? []),
    ];
}

/**
 * Reduce a lock section to a name => version map.
 *
 * @return array<string, string>
 */
function collectPackages(mixed $section): array
{
    if (!is_array($section)) {
        return [];
    }

    $packages = [];

    foreach (array_filter($section, 'is_array') as $package) {
        $name = stringField($package, 'name');

        if ($name === '') {
            continue;
        }

        $packages[$name] = stringField($package, 'version', 'unknown');
    }

    return $packages;
}

/**
 * Read a string field out of a decoded JSON structure, or fall back.
 *
 * Every payload this script reads is `mixed` all the way down, so the narrowing
 * is centralised here rather than repeated as `is_string($x['k'] ?? null)`
 * ternaries that re-read the offset.
 *
 * @param array<array-key, mixed> $data
 */
function stringField(array $data, string $key, string $default = ''): string
{
    return is_string($data[$key] ?? null) ? (string) $data[$key] : $default;
}

/**
 * The written reason an ignored-advisory entry carries, or '' when it carries
 * none.
 *
 * `config.audit.ignore` entries may be a bare advisory id / package name (no
 * reason — Composer then omits `ignoreReason` from the payload entirely), a
 * string value (the reason — Composer emits it as a string), or a rule object
 * (Composer emits it as a string or omits it). A non-string value can only
 * come from a hand-edited payload, and a reason that is not a sentence is no
 * reason at all: both count as missing.
 *
 * @param array<array-key, mixed> $entry
 */
function ignoreReason(array $entry): string
{
    $value = $entry[IGNORE_REASON_FIELD] ?? null;

    if (is_string($value)) {
        return trim($value);
    }

    return '';
}

/**
 * Render an arbitrary decoded value as something printable.
 */
function stringify(mixed $value): string
{
    if (is_string($value)) {
        return $value;
    }

    if (is_scalar($value)) {
        return (string) $value;
    }

    $encoded = json_encode($value);

    return is_string($encoded) ? $encoded : '<unprintable>';
}

/**
 * Coerce a decoded JSON value to a list of printable strings.
 *
 * @return list<string>
 */
function toStringList(mixed $value): array
{
    if (!is_array($value)) {
        return [];
    }

    return array_values(array_map(stringify(...), $value));
}

/**
 * Coerce a decoded JSON object to a string => string map.
 *
 * @return array<string, string>
 */
function toStringMap(mixed $value): array
{
    if (!is_array($value)) {
        return [];
    }

    $map = [];

    foreach (array_keys($value) as $key) {
        $map[(string) $key] = stringify($value[$key]);
    }

    return $map;
}

/**
 * Print the corpus and refuse to continue if it is too small to be believed.
 *
 * "The gate ran and inspected zero packages" is the commonest false pass in this
 * estate and looks exactly like a clean run, so the size is stated out loud and
 * checked, not assumed.
 *
 * @param array{runtime: array<string, string>, dev: array<string, string>} $corpus
 */
function reportAndCheckCorpus(array $corpus, string $lockPath): void
{
    $runtime = count($corpus['runtime']);
    $dev     = count($corpus['dev']);
    $total   = $runtime + $dev;

    fwrite(STDOUT, sprintf(
        "Audit corpus: %d locked package(s) — %d require, %d require-dev (%s).\n",
        $total,
        $runtime,
        $dev,
        $lockPath,
    ));

    if ($total < MIN_AUDITED_PACKAGES) {
        fail(
            sprintf(
                'Audit corpus is %d package(s), below the floor of %d — the audit covered too little to mean anything.',
                $total,
                MIN_AUDITED_PACKAGES,
            ),
            'A clean audit of a truncated corpus is indistinguishable from a clean audit.',
            'Check that composer.lock is the real, committed lock.',
        );
    }

    if ($dev < MIN_AUDITED_DEV_PACKAGES) {
        fail(
            sprintf(
                'Only %d require-dev package(s) in the corpus, below the floor of %d.',
                $dev,
                MIN_AUDITED_DEV_PACKAGES,
            ),
            'S246: this gate exists because a development-dependency exclusion silently hid a HIGH',
            'advisory against squizlabs/php_codesniffer from every repository but one.',
            'Do NOT restore --no-dev and do NOT lower this floor to make the gate pass.',
        );
    }
}

/**
 * Resolve the composer binary and prove it can audit, or die trying.
 *
 * The tool being absent must fail LOUDLY. It must never degrade back into
 * `if [ -f ... ]; then ... fi`, which is how a sibling repo's audit step spent
 * its entire life green having run nothing.
 */
function assertComposerCanAudit(string $composerBin): string
{
    $probe = runProcess([$composerBin, '--version', '--no-interaction']);

    if ($probe['exit'] !== 0 || $probe['stdout'] === '') {
        fail(
            sprintf('Cannot run "%s --version" — the security audit tool is not available.', $composerBin),
            'composer must be on PATH (setup-php provides it) or COMPOSER_BIN must point at it.',
            sprintf(
                'exit=%d stderr=%s',
                $probe['exit'],
                trim($probe['stderr']) !== '' ? trim($probe['stderr']) : '<empty>',
            ),
            'Do NOT wrap the audit in a conditional that skips when the tool is absent.',
        );
    }

    if (preg_match('/Composer(?:\s+version)?\s+(\d+\.\d+\.\d+)/i', $probe['stdout'], $matches) !== 1) {
        fail(
            sprintf('Could not parse a version out of "%s --version".', $composerBin),
            'Output was: ' . trim($probe['stdout']),
        );
    }

    $version = $matches[1];

    if (version_compare($version, MIN_COMPOSER_VERSION, '<')) {
        fail(
            sprintf(
                'Composer %s is too old — `composer audit` exists since 2.4, but its JSON payload only '
                . 'became self-identifying (unconditional "%s" key) in %s.',
                $version,
                ABANDONED_FIELD,
                MIN_COMPOSER_VERSION,
            ),
            'Pin a newer composer in the setup-php step (tools: composer:v2).',
        );
    }

    fwrite(STDOUT, sprintf("Auditing with composer %s (%s)\n", $version, $composerBin));

    return $composerBin;
}

/**
 * Ask composer for the audit payload.
 *
 * The exit code is deliberately NOT used as the verdict: it folds abandoned
 * packages in with real advisories. It is only reported when the payload fails
 * to parse, where it helps explain why.
 */
function captureAuditPayload(string $composerBin): string
{
    $result = runProcess(array_merge([$composerBin], AUDIT_ARGUMENTS));

    if (trim($result['stdout']) === '') {
        fail(
            'composer audit produced no output — the audit did not run.',
            sprintf('exit=%d', $result['exit']),
            'stderr: ' . (trim($result['stderr']) !== '' ? trim($result['stderr']) : '<empty>'),
            'A common cause is a missing or stale composer.lock (--locked needs one).',
        );
    }

    return $result['stdout'];
}

/**
 * Decode the payload, or fail. An unreadable audit is a failed audit.
 *
 * @return array<string, mixed>
 */
function decodePayload(string $raw, string $origin): array
{
    try {
        /** @var mixed $decoded */
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        fail(
            sprintf('Audit payload from %s is not parseable JSON.', $origin),
            'json_decode: ' . $e->getMessage(),
            'First 200 bytes: ' . substr(trim($raw), 0, 200),
        );
    }

    if (!is_array($decoded)) {
        fail(sprintf('Audit payload from %s is not a JSON object.', $origin));
    }

    if (!array_key_exists('advisories', $decoded)) {
        fail(
            sprintf('Audit payload from %s has no "advisories" key.', $origin),
            'composer audit --format=json always emits one, so this is not a composer audit',
            'payload and the gate cannot read it. Failing rather than assuming "no advisories".',
        );
    }

    /** @var array<string, mixed> $decoded */
    return $decoded;
}

/**
 * `composer audit --format=json` emits `[]` for an empty advisory set and a
 * package-keyed object when populated. Normalise both to a map.
 *
 * @return array<string, list<array<array-key, mixed>>>
 */
function normaliseAdvisoryMap(mixed $value): array
{
    if (!is_array($value)) {
        return [];
    }

    $map = [];

    foreach ($value as $package => $entries) {
        if (!is_array($entries)) {
            continue;
        }

        $list = [];

        foreach (array_filter($entries, 'is_array') as $entry) {
            $list[] = $entry;
        }

        $map[(string) $package] = $list;
    }

    return $map;
}

/**
 * Where in the lock a package sits, for the scope label on each finding.
 *
 * This is the information a "dev findings go to a separate report" policy would
 * have bought with a second reporting channel: a reader sees immediately whether
 * production ships the affected package or whether only the toolchain is
 * exposed.
 *
 * @param array{runtime: array<string, string>, dev: array<string, string>} $corpus
 */
function scopeOf(string $package, array $corpus): string
{
    if (array_key_exists($package, $corpus['runtime'])) {
        return 'require';
    }

    if (array_key_exists($package, $corpus['dev'])) {
        return 'require-dev';
    }

    return 'not in lock';
}

/**
 * @param array<array-key, mixed> $advisory
 */
function describeAdvisory(array $advisory): string
{
    $severity = stringField($advisory, 'severity');
    $cve      = stringField($advisory, 'cve');
    $id       = stringField($advisory, 'advisoryId');

    return sprintf(
        '[%s] %s — %s',
        $severity !== '' ? strtoupper($severity) : 'UNKNOWN',
        $cve !== '' ? $cve : ($id !== '' ? $id : 'unidentified'),
        stringField($advisory, 'title', '(no title)'),
    );
}

/**
 * @param array<string, list<array<array-key, mixed>>>                      $advisories
 * @param array{runtime: array<string, string>, dev: array<string, string>} $corpus
 *
 * @return list<string>
 */
function renderAdvisoryLines(array $advisories, array $corpus): array
{
    $lines = [];

    foreach ($advisories as $package => $entries) {
        $affected = '';

        foreach ($entries as $entry) {
            $candidate = stringField($entry, 'affectedVersions');

            if ($candidate !== '') {
                $affected = $candidate;

                break;
            }
        }

        $locked  = $corpus['runtime'][$package] ?? $corpus['dev'][$package] ?? '';
        $lines[] = sprintf(
            '%s [%s]%s%s',
            $package,
            scopeOf($package, $corpus),
            $locked !== '' ? ' locked at ' . $locked : '',
            $affected !== '' ? ' (affected: ' . $affected . ')' : '',
        );

        foreach ($entries as $entry) {
            $lines[] = '  ' . describeAdvisory($entry);
            $link    = stringField($entry, 'link');

            if ($link !== '') {
                $lines[] = '    ' . $link;
            }
        }
    }

    return $lines;
}

/**
 * @param array<string, list<array<array-key, mixed>>> $advisories
 */
function countAdvisories(array $advisories): int
{
    $total = 0;

    foreach ($advisories as $entries) {
        $total += count($entries);
    }

    return $total;
}

/**
 * @param array<string, list<array<array-key, mixed>>>                      $advisories
 * @param array{runtime: array<string, string>, dev: array<string, string>} $corpus
 *
 * @return array{require: int, 'require-dev': int, 'not in lock': int}
 */
function countByScope(array $advisories, array $corpus): array
{
    $require = 0;
    $dev     = 0;
    $unknown = 0;

    foreach (array_keys($advisories) as $package) {
        $scope = scopeOf($package, $corpus);

        if ($scope === 'require') {
            ++$require;
        } elseif ($scope === 'require-dev') {
            ++$dev;
        } else {
            ++$unknown;
        }
    }

    return ['require' => $require, 'require-dev' => $dev, 'not in lock' => $unknown];
}

// ---------------------------------------------------------------------------
// The corpus comes first: state what is being audited before saying anything
// about it.
// ---------------------------------------------------------------------------

$lockPath = $argv[2] ?? (dirname(__DIR__) . '/composer.lock');
$corpus   = readCorpus($lockPath);

reportAndCheckCorpus($corpus, $lockPath);

// ---------------------------------------------------------------------------
// Acquire the payload — either from a file (tests) or from composer (CI).
// ---------------------------------------------------------------------------

$payloadPath = $argv[1] ?? null;

if (is_string($payloadPath) && $payloadPath !== '') {
    if (!is_file($payloadPath)) {
        fail(sprintf('Audit payload "%s" does not exist.', $payloadPath));
    }

    $raw    = (string) file_get_contents($payloadPath);
    $origin = $payloadPath;

    if (trim($raw) === '') {
        fail(sprintf('Audit payload "%s" is empty.', $payloadPath));
    }
} else {
    $composerBin = getenv('COMPOSER_BIN');

    if (!is_string($composerBin) || trim($composerBin) === '') {
        $composerBin = 'composer';
    }

    $raw    = captureAuditPayload(assertComposerCanAudit(trim($composerBin)));
    $origin = 'composer ' . implode(' ', AUDIT_ARGUMENTS);
}

$payload = decodePayload($raw, $origin);

// ---------------------------------------------------------------------------
// Guard — an audit that could not reach its advisory source measured NOTHING.
//
// Same rule as the corpus floor: cannot-measure must fail, never pass.
// ---------------------------------------------------------------------------

// Composer emits the reachability key only when the list is non-empty, so a
// clean audit legitimately lacks it — the pre-2026-12-27 reading ("always
// emits one") was false in every composer version, and this guard reddened a
// CLEAN audit under composer 2.9+/2.10 (finding R2-F2). Absence therefore
// reads as the empty list only when the payload still proves itself a
// composer audit: the ABANDONED_FIELD envelope marker is emitted
// unconditionally from MIN_COMPOSER_VERSION through 2.10. A payload with
// neither key is not an audit, and the doctrine is unchanged — cannot-measure
// must fail, never pass.
if (array_key_exists(UNREACHABLE_REPOS_FIELD, $payload)) {
    $unreachable = toStringList($payload[UNREACHABLE_REPOS_FIELD]);
} elseif (array_key_exists(ABANDONED_FIELD, $payload)) {
    $unreachable = [];
} else {
    fail(
        sprintf(
            'Audit payload from %s has neither a "%s" nor an "%s" key.',
            $origin,
            UNREACHABLE_REPOS_FIELD,
            ABANDONED_FIELD,
        ),
        sprintf(
            'composer audit omits "%s" only when the list is empty and still emits "%s" unconditionally',
            UNREACHABLE_REPOS_FIELD,
            ABANDONED_FIELD,
        ),
        sprintf(
            'from composer %s onward, so a payload with neither key is not a composer audit',
            MIN_COMPOSER_VERSION,
        ),
        'payload and the gate cannot tell whether every advisory repository was reachable.',
        'Failing rather than assuming "all repositories were reachable".',
    );
}

if ($unreachable !== []) {
    $names = [];

    foreach ($unreachable as $repo) {
        $names[] = '  ' . $repo;
    }

    fail(
        sprintf(
            '%d advisory %s — the audit measured nothing.',
            count($names),
            count($names) === 1 ? 'repository was unreachable' : 'repositories were unreachable',
        ),
        ...$names,
    );
}

// ---------------------------------------------------------------------------
// Advisory-only findings. LOUD, but they do not block.
// ---------------------------------------------------------------------------

$ignored = normaliseAdvisoryMap($payload['ignored-advisories'] ?? []);

// ---------------------------------------------------------------------------
// The config.audit.ignore doctrine: an acknowledged advisory carries a
// WRITTEN REASON. The reason is what makes the entry a reviewable decision
// instead of a silent exclusion — an ignore without one is an unrecorded
// decision, and this is the template every fork copies, so the prose alone
// would inherit unenforced. Cannot-measure must fail, never pass: the same
// rule as the corpus floor. (S-example-012, finding example-039.)
// ---------------------------------------------------------------------------

$reasonless = [];

foreach ($ignored as $package => $entries) {
    foreach ($entries as $entry) {
        if (ignoreReason($entry) === '') {
            $reasonless[] = sprintf(
                '%s [%s] — %s',
                $package,
                scopeOf($package, $corpus),
                describeAdvisory($entry),
            );
        }
    }
}

if ($reasonless !== []) {
    fail(
        sprintf(
            '%d ignored %s carr%s no written reason — an ignore without a reason is an unrecorded decision.',
            count($reasonless),
            count($reasonless) === 1 ? 'advisory' : 'advisories',
            count($reasonless) === 1 ? 'ies' : 'y',
        ),
        ...array_merge($reasonless, [
            'config.audit.ignore is the gate\'s only escape hatch, and the doctrine is that',
            'every entry under it is acknowledged in composer.json WITH A WRITTEN REASON, so it',
            'is committed, diffed and reviewed. This gate enforces that instead of only asking',
            'for it: a fork of this template inherits the enforcement, not just the prose.',
            'Give each entry a reason ("advisoryId": "why it cannot be actioned"), or remove',
            'it and fix the advisory. Do not disable this gate and do not restore --no-dev.',
        ]),
    );
}

if ($ignored !== []) {
    annotate(
        'notice',
        sprintf(
            '%d security %s affecting %d package(s) %s IGNORED ' .
            'by composer config — acknowledged, not fixed.',
            countAdvisories($ignored),
            countAdvisories($ignored) === 1 ? 'advisory' : 'advisories',
            count($ignored),
            countAdvisories($ignored) === 1 ? 'is' : 'are',
        ),
        ...renderAdvisoryLines($ignored, $corpus),
    );
}

$abandoned = toStringMap($payload[ABANDONED_FIELD] ?? []);

if ($abandoned !== []) {
    $lines = [];

    foreach ($abandoned as $package => $replacement) {
        $lines[] = sprintf(
            '%s [%s] — %s',
            $package,
            scopeOf($package, $corpus),
            $replacement !== ''
                ? 'replaced by ' . $replacement
                : 'no replacement suggested',
        );
    }

    annotate(
        'warning',
        sprintf('%d abandoned package(s). ADVISORY ONLY — this does NOT fail the build.', count($lines)),
        ...array_merge($lines, [
            'Abandonment is not a vulnerability, and these are usually transitive dependencies',
            'that cannot be fixed from this repo. Blocking on them would make every pull request',
            'red for a reason nobody can act on, and a gate that is red for unrelated reasons',
            'gets switched off — which is how a blind gate comes to exist in the first place.',
        ]),
    );
}

// ---------------------------------------------------------------------------
// The blocking verdict — every scope, including require-dev. That is the whole
// point of S246.
// ---------------------------------------------------------------------------

$advisories = normaliseAdvisoryMap($payload['advisories']);

if ($advisories !== []) {
    $byScope = countByScope($advisories, $corpus);

    fail(
        sprintf(
            'Security audit FAILED — %d %s affecting %d package(s) (%d require, %d require-dev).',
            countAdvisories($advisories),
            countAdvisories($advisories) === 1 ? 'advisory' : 'advisories',
            count($advisories),
            $byScope['require'],
            $byScope['require-dev'],
        ),
        ...array_merge(renderAdvisoryLines($advisories, $corpus), [
            'Update the affected package(s). A require-dev advisory blocks too: the toolchain',
            'runs on the machines holding the deploy credentials, so "it does not ship" is not',
            '"it cannot hurt you".',
            'If an advisory genuinely cannot be actioned, acknowledge it explicitly under',
            'config.audit.ignore in composer.json — with a written reason — so it is recorded in',
            'the repo and reported above as IGNORED. Do not disable this gate and do not restore',
            '--no-dev.',
        ]),
    );
}

fwrite(STDOUT, sprintf(
    "No security advisories affecting the %d locked package(s) audited.\n",
    count($corpus['runtime']) + count($corpus['dev']),
));
fwrite(STDOUT, "Security audit passed.\n");

exit(0);
