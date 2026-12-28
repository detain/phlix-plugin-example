<?php

/**
 * Security Audit Check Test.
 *
 * @copyright 2026 Joe Huss <detain@interserver.net>
 * @license   MIT
 */

declare(strict_types=1);

namespace Phlix\PluginExample\Tests;

use JsonException;
use PHPUnit\Framework\TestCase;

/**
 * S246 — behaviour of `scripts/security-audit-check.php`, by execution.
 *
 * Lane token: S440EXAMPLEGUARDW3Q5.
 *
 * ## The defect these tests pin shut
 *
 * This repository had **no security audit gate at all**: nothing in CI ever
 * asked whether a locked dependency carried a published advisory.
 *
 * On 2026-08-06 CVE-2026-67434 (HIGH, OS command injection) landed against
 * `squizlabs/php_codesniffer`. Only phlix-server went red, because only
 * phlix-server audited its development dependencies. A green that cannot go red
 * is not evidence.
 *
 * ## What is asserted, and why each half exists
 *
 *  1. **The dev half is really audited.** {@see testAnAdvisoryAgainstADevelopmentDependencyBlocks()}
 *     is the direct regression test: a `require-dev` advisory must exit 1 and be
 *     labelled `[require-dev]` so the reader can still see the scope.
 *  2. **`--no-dev` cannot appear.** The audit flags are a declared constant,
 *     read here rather than pattern-matched out of prose, and the workflow is
 *     parsed with its comments stripped — the new job carries a comment naming
 *     the offending flag, and a detector that matches its own documentation is
 *     not a detector.
 *  3. **The gate cannot be neutered.** The audit job must carry no
 *     `continue-on-error` and no `if:` condition — the job slice runs to
 *     end-of-file, so step-level flags are caught too — and the workflow must
 *     still run on `pull_request`.
 *  4. **The corpus is stated and floored.** A gate that ran and inspected zero
 *     packages is the commonest false pass in this estate and looks exactly like
 *     a clean run, so the printed size is checked against an independent count,
 *     and both floors are driven to failure.
 *  5. **Cannot-measure fails.** Missing lock, unparseable lock, missing payload,
 *     empty payload, unparseable payload, unrecognised payload shape, a payload
 *     with neither the unreachable-repositories nor the abandoned envelope key
 *     and an unreachable advisory repository each exit 1 rather than passing.
 *     Composer omits the reachability key when the list is empty, so its
 *     absence reads as "all reachable" only against the unconditional
 *     `abandoned` envelope marker — and the real composer 2.10 clean-audit
 *     shape (no reachability key at all) is convicted GREEN, not just the
 *     hand-built one.
 *  6. **The blocking/advisory split holds.** Abandonment and config-ignored
 *     advisories are loud but non-blocking; a real advisory blocks even when
 *     they are present, so the advisory half cannot become decorative.
 *  7. **The command cannot be neutered at the shell.** The audit step's single
 *     `run:` line is pinned by EQUALITY to the bare gate invocation — `|| true`
 *     keeps every containment check green while making the step always succeed
 *     (C2-review hole H1), so containment is not enough.
 *  8. **The flags cannot be bypassed at the spawn.** The process call that runs
 *     `composer audit` must take its argv from the AUDIT_ARGUMENTS constant,
 *     and the literal `'audit'` must occur nowhere else in the script — an
 *     inline argv would leave the constant, and every assertion reading it,
 *     intact while auditing a different command (C2-review hole H2).
 *  9. **The ignore doctrine is enforced, not rhetorical.** `config.audit.ignore`
 *     is the gate's only escape hatch and its doctrine is a written reason per
 *     entry: an ignored advisory whose entry carries no `ignoreReason` (absent,
 *     empty or whitespace) exits 1 naming the entry, while an entry with a
 *     reason passes identically and stays a loud non-blocking notice — both
 *     arms pinned, so a fork of this template inherits the enforcement (S-example-012).
 *
 * ## Lineage port (example minors campaign, W-min39)
 *
 * The eight-plugin guard family carries two parity markers this flagship's
 * suite lacked: a mint-disciplined lane token
 * ({@see testThisIsTheS440GateSuite()}) — real code, cross-checked against
 * `plugin.json` and the script-side copy, so it survives tokenisation,
 * stays greppable, and fails a fork that copied the template's token —
 * and a committed-lock assertion
 * ({@see testTheCommittedLockExists()}). This repository is the template the
 * other plugins copy, and without the lock assertion a fork that git-ignored
 * its lock (the contradiction the W-min38 batch removed from `.gitignore`)
 * would leave the `composer audit --locked` gate measuring nothing while
 * every guard stayed green. Ported from the family reference, paths adapted
 * to this repository's flat `tests/` layout.
 *
 * @internal
 */
final class SecurityAuditCheckTest extends TestCase
{
    private const SCRIPT = __DIR__ . '/../scripts/security-audit-check.php';

    private const WORKFLOW = __DIR__ . '/../.github/workflows/test.yml';

    private const REAL_LOCK = __DIR__ . '/../composer.lock';

    private const MANIFEST = __DIR__ . '/../plugin.json';

    /** S440 parity-port lane marker — a real code string, cross-checked by {@see testThisIsTheS440GateSuite()} against this repo's own `plugin.json` slug and the script-side copy, so it survives tokenisation, stays greppable, and reddens a fork that never rotated it. */
    private const LANE_TOKEN = 'S440EXAMPLEGUARDW3Q5';

    /**
     * Floors the script enforces, restated here deliberately.
     *
     * Measured on this repository's committed lock 2026-12-23: 31 packages
     * (5 require, 26 require-dev). {@see testFloorsMatchTheScript()} keeps
     * the two copies honest, so lowering the floor in the script alone reddens
     * this suite instead of quietly shrinking the gate.
     */
    private const MIN_PACKAGES = 28;

    private const MIN_DEV_PACKAGES = 24;

    private string $workDir = '';

    protected function setUp(): void
    {
        $dir = sys_get_temp_dir() . '/s246-' . bin2hex(random_bytes(6));
        self::assertTrue(mkdir($dir, 0o700, true), 'temp dir for the audit fixtures');
        $this->workDir = $dir;
    }

    protected function tearDown(): void
    {
        if ($this->workDir === '') {
            return;
        }

        foreach ((array) glob($this->workDir . '/*') as $file) {
            if (is_string($file) && is_file($file)) {
                unlink($file);
            }
        }

        if (is_dir($this->workDir)) {
            rmdir($this->workDir);
        }

        $this->workDir = '';

        parent::tearDown();
    }

    // -----------------------------------------------------------------------
    // The gate exists and is wired into CI.
    // -----------------------------------------------------------------------

    public function testTheGateScriptExists(): void
    {
        self::assertFileExists(self::SCRIPT);
    }

    /**
     * S440 lane marker — mint discipline, not ceremony (example-036).
     *
     * The token is real code (a string constant) so it survives
     * tokenisation rather than living only in a comment that
     * php_strip_whitespace would erase, and it is asserted against the
     * two facts that can actually go wrong externally — the former
     * self-literal `assertSame` could not go red for any reason:
     *
     *  1. the shape is the documented mint pattern — `S440` + uppercase
     *     slug + `GUARD` + a 4-character tail (fork-as-starter step 4) —
     *     and the slug segment equals THIS repository's identity, derived
     *     from `plugin.json` at runtime, not restated as a literal;
     *  2. the script-side copy in `scripts/security-audit-check.php` —
     *     the site the estate census greps inside the shipped gate —
     *     equals the suite-side one.
     *
     * This is the fork's 'you did not rotate the token' tripwire: a fork
     * that renames its manifest (fork step 2) but ships the example's
     * token (skipped fork step 4) reddens rule 1 on its own slug, and a
     * fork that rotates only some sites reddens rule 1 or rule 2. The
     * token lives in three greppable places — the class-docblock
     * `Lane token:` line, this suite's constant, and the script's own
     * `const LANE_TOKEN` — and the assertion below reads the constants
     * rather than restating the token as a fourth literal.
     */
    public function testThisIsTheS440GateSuite(): void
    {
        $matches = [];

        self::assertSame(
            1,
            preg_match('/^S440([A-Z0-9]+)GUARD([A-Z0-9]{4})$/', self::LANE_TOKEN, $matches),
            'The lane token must match the mint pattern the fork docs teach: S440 + uppercase '
            . 'slug + GUARD + a 4-character tail (fork-as-starter step 4). '
            . self::LANE_TOKEN . ' is not that shape.',
        );

        $slug = $matches[1] ?? '';

        self::assertNotSame(
            '',
            $slug,
            'The mint-pattern match captured nothing — the assertion below would be vacuous.',
        );

        self::assertSame(
            $this->expectedLaneSlug(),
            $slug,
            'The slug segment of the lane token must be this repository\'s own, derived from '
            . 'plugin.json at runtime. A fork that renamed its manifest but kept the template\'s '
            . 'token is re-asserting the example\'s identity in the estate census — mint a fresh '
            . 'token in all three sites per fork-as-starter step 4.',
        );

        $source = (string) file_get_contents(self::SCRIPT);
        $found  = [];

        self::assertSame(
            1,
            preg_match("/^const LANE_TOKEN = '([^']+)';$/m", $source, $found),
            'scripts/security-audit-check.php must declare its own LANE_TOKEN — the census '
            . 'greps the shipped gate, not only its test file — and declare it exactly once, '
            . 'so the cross-check below cannot be satisfied by a stray copy.',
        );

        $scriptToken = $found[1] ?? '';

        self::assertNotSame(
            '',
            $scriptToken,
            'The script-side LANE_TOKEN match captured nothing — the assertion below would be vacuous.',
        );

        self::assertSame(
            self::LANE_TOKEN,
            $scriptToken,
            'The script-side and suite-side copies of the lane token must be equal — they are '
            . 'the same identity claimed from two grep surfaces. Rotate them together.',
        );
    }

    public function testTheCommittedLockExists(): void
    {
        // S440: parity requires a COMMITTED lock of the codeload-tarball deps.
        // Without it the gate measures nothing and the audit job cannot run.
        self::assertFileExists(self::REAL_LOCK);
    }

    public function testTheWorkflowRunsTheGateScript(): void
    {
        self::assertStringContainsString(
            'php scripts/security-audit-check.php',
            $this->workflowWithoutComments(),
            'test.yml must invoke the audit gate.',
        );
    }

    /**
     * A gate that only runs on demand is not a gate. The workflow must fire on
     * pull requests, which is the event the audit is meant to block.
     */
    public function testTheWorkflowRunsOnPullRequests(): void
    {
        self::assertMatchesRegularExpression(
            '/^\s*pull_request:?\s*$/m',
            $this->workflowWithoutComments(),
            'The audit must run on pull requests, not only on demand.',
        );
    }

    /**
     * The whole defect in one line. The workflow is read with comments removed
     * because the new job carries a comment explaining what `--no-dev` did, and
     * a check that matches its own documentation proves nothing.
     */
    public function testTheWorkflowDoesNotExcludeDevelopmentDependencies(): void
    {
        $yaml = $this->workflowWithoutComments();

        self::assertStringNotContainsString(
            '--no-dev',
            $yaml,
            'S246: excluding require-dev from the audit is what made a HIGH advisory against '
            . 'squizlabs/php_codesniffer invisible to CI. Do not introduce it.',
        );

        // Non-vacuity, in both directions: the stripper must actually strip
        // (the new job is commented) and must not have emptied the file.
        $raw = (string) file_get_contents(self::WORKFLOW);
        self::assertLessThan(strlen($raw), strlen($yaml), 'the comment stripper removed nothing at all');
        self::assertStringContainsString('composer-audit:', $yaml);
        self::assertStringContainsString('php scripts/security-audit-check.php', $yaml);
    }

    public function testTheAuditJobIsNotNeutered(): void
    {
        $job = $this->auditJob();

        self::assertStringNotContainsString(
            'continue-on-error',
            $job,
            'A security gate that cannot fail the build is the defect this replaces.',
        );

        self::assertDoesNotMatchRegularExpression(
            '/^\s*if:/m',
            $job,
            'A conditional audit job can be skipped, and a skipped check reads as a success.',
        );
    }

    /**
     * The flags are read from the declared constant rather than grepped out of
     * the script body, so this cannot accidentally match a comment.
     */
    public function testTheAuditIsInvokedWithoutTheDevExclusion(): void
    {
        $flags = $this->auditArguments();

        self::assertContains('audit', $flags);
        self::assertContains('--locked', $flags);
        self::assertContains('--format=json', $flags);
        self::assertNotContains(
            '--no-dev',
            $flags,
            'S246: the audit must cover require-dev packages.',
        );
    }

    /**
     * C2-review hole H1: appending `|| true` to the audit run line keeps every
     * containment assertion above green — a neutered command still CONTAINS the
     * gate invocation. The law here is therefore equality: the audit job's one
     * and only `run:` value must be exactly the bare gate invocation. No shell
     * operators (`||`, `&&`, `;`), no redirections, no env-prefix games, and no
     * block scalar hiding extra lines. Step-level `continue-on-error` and `if:`
     * are already caught by {@see testTheAuditJobIsNotNeutered()} — its slice
     * runs from `composer-audit:` to end-of-file — so they are not duplicated.
     */
    public function testTheAuditRunLineIsTheBareGateInvocation(): void
    {
        $matches = [];
        $count   = preg_match_all('/^\s*run:[ \t]*(.*?)[ \t]*$/m', $this->auditJob(), $matches);

        self::assertSame(
            1,
            $count,
            'The audit job must contain exactly one run step so this law binds a single, '
            . 'identifiable command — a second run line is a new escape vector.',
        );

        // Safe: the count assertion above guarantees exactly one capture.
        self::assertSame(
            'php scripts/security-audit-check.php',
            $matches[1][0],
            'The audit run line must be exactly the bare gate invocation. Trailing shell '
            . 'operators (|| true, && :, ; true), output redirections (2>/dev/null) or an '
            . 'env prefix keep the command *contained* in the step — which is all the '
            . 'containment tests can see — while making it unconditionally green (H1).',
        );
    }

    /**
     * C2-review hole H2: every flag assertion above reads the AUDIT_ARGUMENTS
     * CONSTANT, but nothing pinned the composer spawn site to USE it. Rewrite
     * captureAuditPayload() to build an inline argv — dropping `--locked` while
     * the constant survives review untouched — and the gate audits a different
     * command than the one under test, with the flag law still green. Three
     * interlocking rules close that:
     *
     *  1. The spawn function must still exist — a rename is a silent escape hatch.
     *  2. Inside its body (comments token-stripped, so prose cannot satisfy the
     *     regex) exactly one process spawn must take its argv from the constant.
     *  3. The string literal 'audit' may appear exactly once in the whole script.
     *     {@see testTheAuditIsInvokedWithoutTheDevExclusion()} proves that
     *     occurrence sits inside the constant declaration, so no inline audit
     *     argv can exist anywhere — at any call site, in either quoting style.
     */
    public function testTheComposerAuditSpawnBuildsItsArgvFromTheConstant(): void
    {
        $source = (string) file_get_contents(self::SCRIPT);
        $body   = $this->functionBody($source, 'captureAuditPayload');

        self::assertSame(
            1,
            substr_count($body, 'runProcess('),
            'captureAuditPayload() must contain exactly one process spawn — the audit '
            . 'command must be one identifiable call, not a sequence of spawns.',
        );

        self::assertMatchesRegularExpression(
            '/runProcess\s*\([^;]*AUDIT_ARGUMENTS/',
            $body,
            'The composer-audit spawn must build its argv from the AUDIT_ARGUMENTS constant '
            . '(H2). An inline list leaves the constant — and every flag assertion above — '
            . 'intact while running something else.',
        );

        self::assertSame(
            1,
            $this->countStringLiteralsEqualTo($source, 'audit'),
            "The bare string literal 'audit' may appear exactly once in the script — inside "
            . 'the AUDIT_ARGUMENTS declaration. A second occurrence is an inline composer argv '
            . 'somewhere that bypasses the constant (H2).',
        );
    }

    /**
     * S-example-15 (phlix-example-031) — fixture conviction of the
     * functionBody() walker this family leans on. Braced string
     * interpolation opens as ARRAY tokens (`{$…}` = T_CURLY_OPEN,
     * `${…}` = T_DOLLAR_OPEN_CURLY_BRACES) but each is closed by a plain
     * single-char '}' token; a walker that counts only literal '{' toward
     * the depth lets the FIRST interpolation closer balance the function's
     * own opening brace, so the slice silently ends mid-body. Nothing in
     * today's corpus interpolates, which is exactly why this needed a
     * fixture: the truncation is latent, and a future spawn-body that does
     * interpolate would hand the substring assertions above a shortened
     * $body without any of them going red for the right reason. Both arms
     * are convicted, each against a tail marker that only a FULL body
     * carries.
     */
    public function testTheFunctionBodyHelperKeepsTheFullBodyAcrossBracedInterpolation(): void
    {
        $source = <<<'PHP'
<?php

function curly_guarded(): string
{
    $name = 'world';
    $greeting = "hello {$name} and {$name['x']}";
    return $greeting;
}

function dollar_guarded(): string
{
    $suffix = 'tail';
    return "mark-${suffix} after-dollar-closer";
}
PHP;

        $curly = $this->functionBody($source, 'curly_guarded');
        self::assertStringContainsString(
            'return $greeting;',
            $curly,
            'A body containing "{$…}" interpolation must yield the FULL body — the walker '
            . 'truncated at the interpolation closer instead of the function closer.',
        );

        $dollar = $this->functionBody($source, 'dollar_guarded');
        self::assertStringContainsString(
            'after-dollar-closer";',
            $dollar,
            'A body containing "${…}" interpolation must yield the FULL body — the walker '
            . 'truncated at the dollar-brace closer instead of the function closer.',
        );
    }

    public function testFloorsMatchTheScript(): void
    {
        $source = (string) file_get_contents(self::SCRIPT);

        self::assertMatchesRegularExpression(
            '/const MIN_AUDITED_PACKAGES = ' . self::MIN_PACKAGES . ';/',
            $source,
            'Lowering the corpus floor is how this gate would be neutered.',
        );

        self::assertMatchesRegularExpression(
            '/const MIN_AUDITED_DEV_PACKAGES = ' . self::MIN_DEV_PACKAGES . ';/',
            $source,
            'Lowering the require-dev floor re-opens exactly the hole S246 closed.',
        );
    }

    /**
     * S-example-023 — the live count is pinned, not just restated.
     *
     * Every "Measured … committed lock" census of the corpus in the gate
     * script and in this suite must equal the committed lock as it stands
     * today. The 2026-12-16 roll (`837e350`) moved the lock from 32 packages
     * to 31 and the prose rotted behind it in silence; this pin makes the
     * next silent roll redden the suite instead of accruing doc-currency
     * debt. Sites are counted as well as checked: a census reworded out of
     * recognition must not slip past as a vacuous green.
     *
     * @throws JsonException
     */
    public function testTheMeasuredCorpusRestatementsMatchTheCommittedLock(): void
    {
        /** @var array{packages: list<array<string, mixed>>, packages-dev: list<array<string, mixed>>} $lock */
        $lock    = json_decode((string) file_get_contents(self::REAL_LOCK), true, 512, JSON_THROW_ON_ERROR);
        $runtime = count($lock['packages']);
        $dev     = count($lock['packages-dev']);

        /** @var array<string, string> $sources */
        $sources = [
            'scripts/security-audit-check.php' => (string) file_get_contents(self::SCRIPT),
            'tests/SecurityAuditCheckTest.php' => (string) file_get_contents(__FILE__),
        ];

        $totalPattern = '/committed lock [0-9]{4}-[0-9]{2}-[0-9]{2}: ([0-9]+) packages'
            . ' \(([0-9]+) require[ ,+]+([0-9]+) require-dev\)/';
        $devPattern   = '/committed lock [0-9]{4}-[0-9]{2}-[0-9]{2}: ([0-9]+) dev packages/';

        $totals  = 0;
        $devOnly = 0;

        foreach ($sources as $label => $source) {
            // Docblocks wrap at the house column, so a census can straddle two
            // lines with the comment ruler between them; flatten whitespace
            // AND the ruler rather than let a line break hide a stale figure.
            $flat = (string) preg_replace('/\s+/', ' ', $source);
            $flat = (string) preg_replace('/\s+\*\s+/', ' ', $flat);

            $found = [];
            preg_match_all($totalPattern, $flat, $found, PREG_SET_ORDER);

            foreach ($found as $site) {
                ++$totals;
                self::assertSame(
                    $runtime + $dev,
                    (int) $site[1],
                    $label . ' restates a total-corpus figure that is not the committed lock.',
                );
                self::assertSame(
                    $runtime,
                    (int) $site[2],
                    $label . ' restates a require-corpus figure that is not the committed lock.',
                );
                self::assertSame(
                    $dev,
                    (int) $site[3],
                    $label . ' restates a require-dev corpus figure that is not the committed lock.',
                );
            }

            $devSites = [];
            preg_match_all($devPattern, $flat, $devSites, PREG_SET_ORDER);

            foreach ($devSites as $site) {
                ++$devOnly;
                self::assertSame(
                    $dev,
                    (int) $site[1],
                    $label . ' restates a dev-half figure that is not the committed lock.',
                );
            }
        }

        self::assertSame(
            2,
            $totals,
            'The pin must see one total-corpus census in the script and one in this suite; a'
            . ' missing site means a restatement was reworded out of recognition — rewrite this'
            . ' test deliberately, not by accident.',
        );
        self::assertSame(
            1,
            $devOnly,
            'The script\'s dev-half census must stay in the pattern\'s reach, or the dev floor'
            . ' loses its measured-figure pin.',
        );
    }

    /**
     * S-example-023 — roll discipline enforced by history, not by prose.
     * Widened by the 2026-12-27 wave cure: classification is now by what a
     * commit DOES, not by what its subject SAYS.
     *
     * The CHANGELOG declared the roll ritual on 2026-12-02: a dependency roll
     * adopts a `chore(deps):` subject and gets an entry. The 2026-12-16 pair
     * (`837e350`, `35fefe1`) landed silently anyway — the silent roll is the
     * root cause of this file's whole doc-currency debt family. From the ritual's
     * own recording date forward, every roll-class commit must be cited by its
     * short sha in CHANGELOG.md.
     *
     * Roll-class membership has two arms. The first is the path arm: any commit
     * whose diff touches composer.lock is a lock move whatever prefix it
     * carries. Subject-only classification was the hole the 2026-12-27 wave
     * commit `9d78908` fell through — six packages advanced under a `fix:`
     * subject, and a guard keyed to the subject never looked at it, so the roll
     * went uncited. The second arm is the old subject class (`chore(deps):`, or
     * the retired bare "updated libs"), kept as a union so a roll-class commit
     * that moves no lock (a CI-pin `chore(deps):` like `35fefe1`'s setup-php
     * normalization) stays in reach.
     *
     * CI-clone-depth safe: the scan walks whatever history `git log` can
     * show, so a shallow checkout simply sees fewer commits and can never
     * false-fail; the phpunit job fetches full depth, which is where the leg
     * earns its keep. The window starts at the ritual's date so pre-ritual
     * rolls recorded in prose (the 2026-11-13 `b2c9faa` batch) are not
     * retro-convicted.
     */
    public function testEveryRollCommitSinceTheRitualIsCitedInTheChangelog(): void
    {
        $root      = dirname(__DIR__);
        $changelog = (string) file_get_contents($root . '/CHANGELOG.md');

        // Explicit ISO instant: git's bare-date parser reads "2026-12-02"
        // as a TIME (20:26) glued to a day, which silently shifts the
        // window mid-day; the T-form parses as a date at midnight.
        $gitLog = (string) shell_exec(sprintf(
            'git -C %s log --since=2026-12-02T00:00:00 --pretty=format:%s 2>/dev/null',
            escapeshellarg($root),
            escapeshellarg('%h%x1f%s'),
        ));

        self::assertNotSame(
            '',
            $gitLog,
            'The roll-discipline scan measured nothing: git log produced no output. The suite'
            . ' must run inside a git checkout of this repository.',
        );

        // Path arm: the commits whose diff touches the lock. Same window,
        // same %h abbreviation as the subject scan above, so shas compare
        // byte-for-byte between the two lists.
        $lockLog = trim((string) shell_exec(sprintf(
            'git -C %s log --since=2026-12-02T00:00:00 --pretty=format:%%h -- composer.lock 2>/dev/null',
            escapeshellarg($root),
        )));

        $lockTouched = [];

        foreach ($lockLog === '' ? [] : explode("\n", $lockLog) as $lockSha) {
            $lockTouched[$lockSha] = true;
        }

        $isShallow = trim((string) shell_exec(
            'git -C ' . escapeshellarg($root) . ' rev-parse --is-shallow-repository 2>/dev/null'
        )) === 'true';

        $rollCommits = 0;

        foreach (explode("\n", $gitLog) as $line) {
            $fields = explode(chr(31), $line, 2);

            if (count($fields) !== 2) {
                continue;
            }

            [$sha, $subject] = $fields;

            $isRoll = isset($lockTouched[$sha])
                || preg_match('/^(chore\(deps\)|updated libs)/i', $subject) === 1;

            if (!$isRoll) {
                continue;
            }

            ++$rollCommits;

            self::assertStringContainsString(
                $sha,
                $changelog,
                sprintf(
                    'Roll commit %s ("%s") has no CHANGELOG mention. The roll ritual declared'
                    . ' 2026-12-02 requires every lock move and every chore(deps)-class commit'
                    . ' to be recorded in CHANGELOG.md — a silent roll is how this repository\'s'
                    . ' doc-currency debt accrues.',
                    $sha,
                    $subject,
                ),
            );
        }

        if (!$isShallow) {
            // At least six commits in this window are roll-class on the
            // full history: three by subject (ee1b90d, 837e350, 35fefe1)
            // and three that move composer.lock under a fix: subject
            // (2b40855, c5493d0, 9d78908). A full scan finding fewer means
            // the path arm or the window moved without this test. The
            // floor stays at six: a cure commit citing its own
            // chore(deps) subject (9cab623) joins the class and moves the
            // live count, so the pin is the pre-cure floor, not a census.
            self::assertGreaterThanOrEqual(
                6,
                $rollCommits,
                'The ritual window (since 2026-12-02) holds at least six roll-class commits'
                . ' (ee1b90d, 837e350, 35fefe1, 2b40855, c5493d0, 9d78908); a full-history scan'
                . ' finding fewer means the class arms or the window moved without this test.',
            );
        }
    }

    // -----------------------------------------------------------------------
    // The corpus is stated out loud.
    // -----------------------------------------------------------------------

    public function testItPrintsTheCorpusItExamined(): void
    {
        $runtime = self::MIN_PACKAGES;
        $dev     = self::MIN_DEV_PACKAGES;

        $result = $this->runGate(
            $this->payload(['advisories' => [], 'unreachable-repositories' => []]),
            $this->lock($runtime, $dev),
        );

        self::assertSame(0, $result['exit'], $result['output']);
        self::assertStringContainsString(
            sprintf(
                'Audit corpus: %d locked package(s) — %d require, %d require-dev',
                $runtime + $dev,
                $runtime,
                $dev,
            ),
            $result['output'],
        );
        self::assertStringContainsString(
            sprintf('No security advisories affecting the %d locked package(s)', $runtime + $dev),
            $result['output'],
        );
    }

    /**
     * Against the repo's own lock, with no lock argument, the reported corpus
     * must equal an independent count of that lock — and that count must clear
     * both floors, so the floors are known to be satisfiable here.
     *
     * @throws JsonException
     */
    public function testTheDefaultCorpusIsTheReposOwnLock(): void
    {
        /** @var array{packages: list<array<string, mixed>>, packages-dev: list<array<string, mixed>>} $lock */
        $lock    = json_decode((string) file_get_contents(self::REAL_LOCK), true, 512, JSON_THROW_ON_ERROR);
        $runtime = count($lock['packages']);
        $dev     = count($lock['packages-dev']);

        self::assertGreaterThanOrEqual(
            self::MIN_PACKAGES,
            $runtime + $dev,
            'the repo lock must clear the total floor the gate enforces',
        );
        self::assertGreaterThanOrEqual(
            self::MIN_DEV_PACKAGES,
            $dev,
            'the repo lock must clear the require-dev floor the gate enforces',
        );

        $result = $this->runGate($this->payload(['advisories' => [], 'unreachable-repositories' => []]));

        self::assertSame(0, $result['exit'], $result['output']);
        self::assertStringContainsString(
            sprintf(
                'Audit corpus: %d locked package(s) — %d require, %d require-dev',
                $runtime + $dev,
                $runtime,
                $dev,
            ),
            $result['output'],
        );
    }

    public function testACorpusBelowTheTotalFloorFails(): void
    {
        $result = $this->runGate($this->payload(['advisories' => []]), $this->lock(0, self::MIN_DEV_PACKAGES));

        self::assertSame(1, $result['exit'], $result['output']);
        self::assertStringContainsString(
            sprintf(
                '::error::Audit corpus is %d package(s), below the floor of %d',
                self::MIN_DEV_PACKAGES,
                self::MIN_PACKAGES,
            ),
            $result['output'],
        );
    }

    /**
     * The direct anti-regression: a lock whose dev half has been emptied — which
     * is exactly what `--no-dev` produces — must not read as a clean audit.
     */
    public function testACorpusWithNoDevelopmentPackagesFails(): void
    {
        $result = $this->runGate(
            $this->payload(['advisories' => []]),
            $this->lock(self::MIN_PACKAGES + self::MIN_DEV_PACKAGES, 0),
        );

        self::assertSame(1, $result['exit'], $result['output']);
        self::assertStringContainsString(
            sprintf(
                '::error::Only 0 require-dev package(s) in the corpus, below the floor of %d',
                self::MIN_DEV_PACKAGES,
            ),
            $result['output'],
        );
        self::assertStringContainsString('Do NOT restore --no-dev', $result['output']);
    }

    public function testAMissingLockFails(): void
    {
        $result = $this->runGate($this->payload(['advisories' => []]), $this->workDir . '/absent.lock');

        self::assertSame(1, $result['exit'], $result['output']);
        self::assertStringContainsString('::error::composer.lock not found', $result['output']);
    }

    public function testAnUnparseableLockFails(): void
    {
        $path = $this->workDir . '/broken.lock';
        file_put_contents($path, '{ "packages": ');

        $result = $this->runGate($this->payload(['advisories' => []]), $path);

        self::assertSame(1, $result['exit'], $result['output']);
        self::assertStringContainsString('is not parseable JSON', $result['output']);
    }

    public function testALockWithoutAPackagesKeyFails(): void
    {
        $path = $this->workDir . '/notalock.lock';
        file_put_contents($path, '{"hello":"world"}');

        $result = $this->runGate($this->payload(['advisories' => []]), $path);

        self::assertSame(1, $result['exit'], $result['output']);
        self::assertStringContainsString('has no "packages" key', $result['output']);
    }

    // -----------------------------------------------------------------------
    // The blocking verdict — including the dev half, which is the point.
    // -----------------------------------------------------------------------

    /**
     * The exact 2026-08-06 finding, replayed: a HIGH advisory against a package
     * that lives in `require-dev`. With no audit gate, or with a `--no-dev` one,
     * this was invisible.
     */
    public function testAnAdvisoryAgainstADevelopmentDependencyBlocks(): void
    {
        $lock = $this->lock(
            self::MIN_PACKAGES,
            self::MIN_DEV_PACKAGES,
            ['squizlabs/php_codesniffer' => ['scope' => 'dev', 'version' => '4.0.1']],
        );

        $result = $this->runGate(
            $this->payload([
                'unreachable-repositories' => [],
                'advisories' => [
                    'squizlabs/php_codesniffer' => [[
                        'advisoryId'       => 'PKSA-vvvv-wwww-xxxx',
                        'packageName'      => 'squizlabs/php_codesniffer',
                        'affectedVersions' => '<3.13.6|>=4.0.0,<4.0.2',
                        'title'            => 'OS command injection in the diff/report writer',
                        'cve'              => 'CVE-2026-67434',
                        'link'             => 'https://github.com/advisories/GHSA-hmqg-cxww-wqhq',
                        'severity'         => 'high',
                    ]],
                ],
            ]),
            $lock,
        );

        self::assertSame(1, $result['exit'], $result['output']);
        self::assertStringContainsString(
            '::error::Security audit FAILED — 1 advisory affecting 1 package(s) (0 require, 1 require-dev).',
            $result['output'],
        );
        self::assertStringContainsString(
            'squizlabs/php_codesniffer [require-dev] locked at 4.0.1 (affected: <3.13.6|>=4.0.0,<4.0.2)',
            $result['output'],
        );
        self::assertStringContainsString('[HIGH] CVE-2026-67434 — OS command injection', $result['output']);
        self::assertStringContainsString('https://github.com/advisories/GHSA-hmqg-cxww-wqhq', $result['output']);
    }

    public function testAnAdvisoryAgainstARuntimeDependencyBlocksAndIsLabelledAsSuch(): void
    {
        $lock = $this->lock(
            self::MIN_PACKAGES,
            self::MIN_DEV_PACKAGES,
            ['vendor/runtime-thing' => ['scope' => 'runtime', 'version' => '1.0.0']],
        );

        $result = $this->runGate(
            $this->payload([
                'unreachable-repositories' => [],
                'advisories' => [
                    'vendor/runtime-thing' => [[
                        'advisoryId'       => 'PKSA-aaaa-bbbb-cccc',
                        'affectedVersions' => '<1.0.1',
                        'title'            => 'Remote code execution',
                        'cve'              => 'CVE-2026-00001',
                        'severity'         => 'critical',
                    ]],
                ],
            ]),
            $lock,
        );

        self::assertSame(1, $result['exit'], $result['output']);
        self::assertStringContainsString('(1 require, 0 require-dev)', $result['output']);
        self::assertStringContainsString('vendor/runtime-thing [require] locked at 1.0.0', $result['output']);
        self::assertStringContainsString('[CRITICAL] CVE-2026-00001', $result['output']);
    }

    /**
     * A succeeding control beside the failure: the same corpus, the same script,
     * an empty advisory set. Without this the red above could be produced by
     * anything at all.
     */
    public function testTheSameCorpusPassesWhenThereAreNoAdvisories(): void
    {
        $lock = $this->lock(
            self::MIN_PACKAGES,
            self::MIN_DEV_PACKAGES,
            ['squizlabs/php_codesniffer' => ['scope' => 'dev', 'version' => '4.0.4']],
        );

        $result = $this->runGate(
            $this->payload(['advisories' => [], 'abandoned' => [], 'unreachable-repositories' => []]),
            $lock,
        );

        self::assertSame(0, $result['exit'], $result['output']);
        self::assertStringContainsString('Security audit passed.', $result['output']);
        self::assertStringNotContainsString('::error::', $result['output']);
    }

    // -----------------------------------------------------------------------
    // Advisory-only findings are loud but do not block.
    // -----------------------------------------------------------------------

    public function testAbandonedPackagesWarnLoudlyButDoNotBlock(): void
    {
        $lock = $this->lock(
            self::MIN_PACKAGES,
            self::MIN_DEV_PACKAGES,
            ['fgrosse/phpasn1' => ['scope' => 'runtime', 'version' => '2.5.0']],
        );

        $result = $this->runGate(
            $this->payload([
                'advisories' => [],
                'abandoned'  => ['fgrosse/phpasn1' => '', 'web-auth/metadata-service' => 'web-auth/webauthn-lib'],
                'unreachable-repositories' => [],
            ]),
            $lock,
        );

        self::assertSame(0, $result['exit'], $result['output']);
        self::assertStringContainsString('::warning::2 abandoned package(s). ADVISORY ONLY', $result['output']);
        self::assertStringContainsString('fgrosse/phpasn1 [require] — no replacement suggested', $result['output']);
        self::assertStringContainsString(
            'web-auth/metadata-service [not in lock] — replaced by web-auth/webauthn-lib',
            $result['output'],
        );
        self::assertStringContainsString('Security audit passed.', $result['output']);
    }

    public function testAnAdvisoryStillBlocksWhenAbandonedPackagesArePresent(): void
    {
        $lock = $this->lock(
            self::MIN_PACKAGES,
            self::MIN_DEV_PACKAGES,
            ['vendor/broken' => ['scope' => 'dev', 'version' => '2.0.0']],
        );

        $result = $this->runGate(
            $this->payload([
                'unreachable-repositories' => [],
                'advisories' => [
                    'vendor/broken' => [[
                        'advisoryId' => 'PKSA-dddd-eeee-ffff',
                        'title'      => 'Path traversal',
                        'cve'        => 'CVE-2026-00002',
                        'severity'   => 'medium',
                    ]],
                ],
                'abandoned' => ['fgrosse/phpasn1' => ''],
            ]),
            $lock,
        );

        self::assertSame(1, $result['exit'], $result['output']);
        self::assertStringContainsString('::warning::1 abandoned package(s)', $result['output']);
        self::assertStringContainsString('::error::Security audit FAILED', $result['output']);
    }

    public function testConfigIgnoredAdvisoriesAreReportedAsAcknowledgedNotHidden(): void
    {
        $lock = $this->lock(
            self::MIN_PACKAGES,
            self::MIN_DEV_PACKAGES,
            ['vendor/unfixable' => ['scope' => 'runtime', 'version' => '3.1.0']],
        );

        $result = $this->runGate(
            $this->payload([
                'advisories'         => [],
                'ignored-advisories' => [
                    'vendor/unfixable' => [[
                        'advisoryId'   => 'PKSA-gggg-hhhh-iiii',
                        'title'        => 'Denial of service',
                        'cve'          => 'CVE-2026-00003',
                        'severity'     => 'low',
                        'ignoreReason' => 'Upstream is archived; no fixed release exists and the package is dev-only.',
                    ]],
                ],
                'unreachable-repositories' => [],
            ]),
            $lock,
        );

        self::assertSame(0, $result['exit'], $result['output']);
        self::assertStringContainsString(
            '::notice::1 security advisory affecting 1 package(s) is IGNORED',
            $result['output'],
        );
        self::assertStringContainsString('vendor/unfixable [require] locked at 3.1.0', $result['output']);
        self::assertStringNotContainsString('::error::', $result['output']);
    }

    /**
     * S-example-012 — the blocking arm: `config.audit.ignore` is the gate's only
     * escape hatch and the doctrine is a WRITTEN REASON per entry. Composer
     * omits `ignoreReason` entirely when the rule was a bare id, so a
     * reasonless entry here is an unrecorded decision — and this repository is
     * the template forks copy, so prose-only policing would inherit unenforced.
     */
    public function testAReasonlessIgnoredAdvisoryBlocks(): void
    {
        $lock = $this->lock(
            self::MIN_PACKAGES,
            self::MIN_DEV_PACKAGES,
            ['vendor/unfixable' => ['scope' => 'runtime', 'version' => '3.1.0']],
        );

        $result = $this->runGate(
            $this->payload([
                'advisories'         => [],
                'ignored-advisories' => [
                    'vendor/unfixable' => [[
                        'advisoryId' => 'PKSA-gggg-hhhh-iiii',
                        'title'      => 'Denial of service',
                        'cve'        => 'CVE-2026-00003',
                        'severity'   => 'low',
                    ]],
                ],
                'unreachable-repositories' => [],
            ]),
            $lock,
        );

        self::assertSame(1, $result['exit'], $result['output']);
        self::assertStringContainsString(
            '::error::1 ignored advisory carries no written reason'
            . ' — an ignore without a reason is an unrecorded decision.',
            $result['output'],
        );
        self::assertStringContainsString(
            'vendor/unfixable [require] — [LOW] CVE-2026-00003 — Denial of service',
            $result['output'],
        );
        self::assertStringContainsString('WITH A WRITTEN REASON', $result['output']);
        self::assertStringNotContainsString('::notice::', $result['output']);
    }

    /**
     * The whitespace-only reason is the same hole wearing a space: trim() is
     * what separates a written reason from an empty one.
     */
    public function testAWhitespaceOnlyIgnoreReasonBlocksToo(): void
    {
        $lock = $this->lock(
            self::MIN_PACKAGES,
            self::MIN_DEV_PACKAGES,
            ['vendor/unfixable' => ['scope' => 'runtime', 'version' => '3.1.0']],
        );

        $result = $this->runGate(
            $this->payload([
                'advisories'         => [],
                'ignored-advisories' => [
                    'vendor/unfixable' => [[
                        'advisoryId'   => 'PKSA-gggg-hhhh-iiii',
                        'title'        => 'Denial of service',
                        'severity'     => 'low',
                        'ignoreReason' => "   \t ",
                    ]],
                ],
                'unreachable-repositories' => [],
            ]),
            $lock,
        );

        self::assertSame(1, $result['exit'], $result['output']);
        self::assertStringContainsString('::error::1 ignored advisory carries no written reason', $result['output']);
    }

    /**
     * The enforcement must read the field Composer 2.10 actually emits
     * (`ignoreReason`, omitted when the rule carried no reason), not a
     * field name this suite invented — a renamed payload key would make both
     * behaviour arms pass against a shape no composer audit ever produces.
     */
    public function testTheReasonEnforcementReadsComposersIgnoreReasonField(): void
    {
        $source = (string) file_get_contents(self::SCRIPT);

        self::assertMatchesRegularExpression(
            "/const IGNORE_REASON_FIELD = 'ignoreReason';/",
            $source,
            'The gate must declare the composer payload field it enforces as a constant '
            . 'so this test can pin it, and the value must be the key composer audit emits.',
        );

        self::assertStringContainsString(
            'IGNORE_REASON_FIELD',
            $this->functionBody($source, 'ignoreReason'),
            'ignoreReason() must read the declared constant, not a re-typed literal that '
            . 'could drift from the payload field while both behaviour arms stay green.',
        );
    }

    /**
     * The reachability guard's two envelope keys must be declared constants
     * the guard body reads, not re-typed literals — the same shape
     * {@see testTheReasonEnforcementReadsComposersIgnoreReasonField()} pins
     * for `ignoreReason`. A literal that drifted from the real composer
     * output shape would keep both behaviour arms green while asserting on
     * a key no composer audit ever emits, which is exactly how R2-F2 hid:
     * the guard asserted a key composer only emits when non-empty.
     */
    public function testTheReachabilityGuardReadsDeclaredEnvelopeFieldConstants(): void
    {
        $source = (string) file_get_contents(self::SCRIPT);

        self::assertMatchesRegularExpression(
            "/const UNREACHABLE_REPOS_FIELD = 'unreachable-repositories';/",
            $source,
            'The gate must declare the reachability payload key as a constant, and the value '
            . 'must be the key composer audit emits when the list is non-empty.',
        );

        self::assertMatchesRegularExpression(
            "/const ABANDONED_FIELD = 'abandoned';/",
            $source,
            'The gate must declare the audit-envelope payload key as a constant, and the value '
            . 'must be the key composer audit emits unconditionally from MIN_COMPOSER_VERSION.',
        );

        self::assertStringContainsString(
            'array_key_exists(UNREACHABLE_REPOS_FIELD, $payload)',
            $source,
            'The reachability guard must read the declared constant, not a literal that could '
            . 'drift from the payload field while both behaviour arms stay green.',
        );

        self::assertStringContainsString(
            'array_key_exists(ABANDONED_FIELD, $payload)',
            $source,
            'The envelope marker that licenses the key omission must be the declared constant.',
        );
    }

    // -----------------------------------------------------------------------
    // Cannot-measure must fail, never skip.
    // -----------------------------------------------------------------------

    public function testAnUnreachableAdvisoryRepositoryFails(): void
    {
        $result = $this->runGate(
            $this->payload(['advisories' => [], 'unreachable-repositories' => ['https://repo.packagist.org']]),
            $this->lock(self::MIN_PACKAGES, self::MIN_DEV_PACKAGES),
        );

        self::assertSame(1, $result['exit'], $result['output']);
        self::assertStringContainsString(
            '::error::1 advisory repository was unreachable — the audit measured nothing.',
            $result['output'],
        );
    }

    public function testAMissingPayloadFails(): void
    {
        $result = $this->runGate(
            $this->workDir . '/absent.json',
            $this->lock(self::MIN_PACKAGES, self::MIN_DEV_PACKAGES),
        );

        self::assertSame(1, $result['exit'], $result['output']);
        self::assertStringContainsString('does not exist', $result['output']);
    }

    public function testAnEmptyPayloadFails(): void
    {
        $path = $this->workDir . '/empty.json';
        file_put_contents($path, "   \n");

        $result = $this->runGate($path, $this->lock(self::MIN_PACKAGES, self::MIN_DEV_PACKAGES));

        self::assertSame(1, $result['exit'], $result['output']);
        self::assertStringContainsString('is empty', $result['output']);
    }

    public function testAnUnparseablePayloadFails(): void
    {
        $path = $this->workDir . '/bad.json';
        file_put_contents($path, 'not json at all');

        $result = $this->runGate($path, $this->lock(self::MIN_PACKAGES, self::MIN_DEV_PACKAGES));

        self::assertSame(1, $result['exit'], $result['output']);
        self::assertStringContainsString('is not parseable JSON', $result['output']);
    }

    public function testAPayloadWithoutAnAdvisoriesKeyFails(): void
    {
        $result = $this->runGate(
            $this->payload(['something-else' => []]),
            $this->lock(self::MIN_PACKAGES, self::MIN_DEV_PACKAGES),
        );

        self::assertSame(1, $result['exit'], $result['output']);
        self::assertStringContainsString('has no "advisories" key', $result['output']);
    }

    /**
     * Finding R2-F2 (2026-12-27): composer emits `unreachable-repositories`
     * ONLY when the list is non-empty — verified against the upstream
     * `Auditor` source in every version that has the key (2.9.0 through
     * 2.10.x), and reproduced live on composer 2.10.1 on this box, where a
     * clean `composer audit --locked --format=json` printed
     * `advisories`/`abandoned`/`filter` and no reachability key at all. The
     * old guard read that omission as "not an audit" and reddened the CI
     * composer-audit job on a CLEAN lock. The cure accepts the omission as
     * the empty list only when the payload still proves itself a composer
     * audit via the unconditional `abandoned` envelope marker; a payload
     * with NEITHER key is still not an audit and must still fail.
     */
    public function testTheRealComposerCleanShapeWithoutReachabilityKeyPasses(): void
    {
        $result = $this->runGate(
            $this->payload(['advisories' => [], 'abandoned' => [], 'filter' => []]),
            $this->lock(self::MIN_PACKAGES, self::MIN_DEV_PACKAGES),
        );

        self::assertSame(0, $result['exit'], $result['output']);
        self::assertStringContainsString('Security audit passed', $result['output']);
    }

    public function testAPayloadWithoutAnyAuditEnvelopeKeyFails(): void
    {
        $result = $this->runGate(
            $this->payload(['advisories' => []]),
            $this->lock(self::MIN_PACKAGES, self::MIN_DEV_PACKAGES),
        );

        self::assertSame(1, $result['exit'], $result['output']);
        self::assertStringContainsString(
            'has neither a "unreachable-repositories" nor an "abandoned" key',
            $result['output'],
        );
    }

    public function testAMissingComposerBinaryFailsInsteadOfSkipping(): void
    {
        $result = $this->runGate(
            null,
            $this->lock(self::MIN_PACKAGES, self::MIN_DEV_PACKAGES),
            ['COMPOSER_BIN' => '/nonexistent/composer'],
        );

        self::assertSame(1, $result['exit'], $result['output']);
        self::assertStringContainsString(
            '::error::Cannot run "/nonexistent/composer --version"',
            $result['output'],
        );
    }

    // -----------------------------------------------------------------------
    // Helpers.
    // -----------------------------------------------------------------------

    /**
     * Run the gate as a subprocess and capture its merged output and exit code.
     *
     * @param array<string, string> $env
     *
     * @return array{exit: int, output: string}
     */
    private function runGate(?string $payloadPath, ?string $lockPath = null, array $env = []): array
    {
        $command = ['php', self::SCRIPT];

        if ($payloadPath !== null) {
            $command[] = $payloadPath;

            if ($lockPath !== null) {
                $command[] = $lockPath;
            }
        } elseif ($lockPath !== null) {
            $command[] = '';
            $command[] = $lockPath;
        }

        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $pipes       = [];
        $process     = proc_open(
            $command,
            $descriptors,
            $pipes,
            null,
            $env === [] ? null : $env + ['PATH' => (string) getenv('PATH')],
        );

        self::assertNotFalse($process, 'could not start the gate script');

        fclose($pipes[0]);
        $stdout = (string) stream_get_contents($pipes[1]);
        $stderr = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return ['exit' => proc_close($process), 'output' => $stdout . $stderr];
    }

    /**
     * Write a `composer audit --format=json` payload and return its path.
     *
     * @param array<string, mixed> $payload
     */
    private function payload(array $payload): string
    {
        $path = $this->workDir . '/audit-' . bin2hex(random_bytes(4)) . '.json';
        file_put_contents($path, (string) json_encode($payload, JSON_PRETTY_PRINT));

        return $path;
    }

    /**
     * Write a synthetic `composer.lock` with a known package count.
     *
     * Named packages are placed in the requested section so the scope label can
     * be asserted; the filler packages make up the remainder of the count.
     *
     * @param array<string, array{scope: 'runtime'|'dev', version: string}> $named
     */
    private function lock(int $runtime, int $dev, array $named = []): string
    {
        /** @var array{packages: list<array{name: string, version: string}>, packages-dev: list<array{name: string, version: string}>} $sections */
        $sections = ['packages' => [], 'packages-dev' => []];

        foreach ($named as $name => $spec) {
            $key              = $spec['scope'] === 'dev' ? 'packages-dev' : 'packages';
            $sections[$key][] = ['name' => $name, 'version' => $spec['version']];
        }

        while (count($sections['packages']) < $runtime) {
            $sections['packages'][] = [
                'name' => 'filler/runtime-' . count($sections['packages']),
                'version' => '1.0.0',
            ];
        }

        while (count($sections['packages-dev']) < $dev) {
            $sections['packages-dev'][] = [
                'name' => 'filler/dev-' . count($sections['packages-dev']),
                'version' => '1.0.0',
            ];
        }

        $path = $this->workDir . '/composer-' . bin2hex(random_bytes(4)) . '.lock';
        file_put_contents($path, (string) json_encode($sections, JSON_PRETTY_PRINT));

        return $path;
    }

    /**
     * The slug segment the lane token must carry, derived from this
     * repository's own `plugin.json` name at runtime — the prefix stripped,
     * hyphens removed, upper-cased — never restated as a literal. A fork
     * that renamed its manifest (fork step 2) changes this value with the
     * rename, which is exactly what reddens a suite still asserting the
     * template's token.
     *
     * @throws JsonException
     */
    private function expectedLaneSlug(): string
    {
        /** @var array<string, mixed> $manifest */
        $manifest = json_decode((string) file_get_contents(self::MANIFEST), true, 512, JSON_THROW_ON_ERROR);

        self::assertIsString(
            $manifest['name'] ?? null,
            'plugin.json must carry a string "name" — the lane-token slug is derived from it.',
        );

        $name = (string) $manifest['name'];

        self::assertStringStartsWith('phlix-plugin-', $name, 'plugin.json "name" must keep the phlix-plugin- prefix.');

        return strtoupper(str_replace('-', '', substr($name, strlen('phlix-plugin-'))));
    }

    /**
     * The workflow with every YAML comment removed.
     *
     * The audit job documents what `--no-dev` used to do, so a raw substring
     * search over this file would match the explanation rather than the
     * configuration.
     */
    private function workflowWithoutComments(): string
    {
        $lines = explode("\n", (string) file_get_contents(self::WORKFLOW));
        $kept  = [];

        foreach ($lines as $line) {
            $stripped = preg_replace('/(?:^|\s)#.*$/', '', $line);
            $kept[]   = is_string($stripped) ? $stripped : $line;
        }

        return implode("\n", $kept);
    }

    /**
     * Everything in the workflow from the audit job onwards, comments stripped.
     *
     * The audit job is deliberately the LAST job in the file, so this slice is
     * exactly that job — a neutering flag on some other job cannot satisfy or
     * break the assertions above.
     */
    private function auditJob(): string
    {
        $yaml   = $this->workflowWithoutComments();
        $offset = strpos($yaml, 'composer-audit:');

        self::assertNotFalse($offset, 'the workflow must declare a composer-audit job');

        $job = substr($yaml, $offset);

        self::assertStringContainsString(
            'php scripts/security-audit-check.php',
            $job,
            'the audit job must be the last job in the workflow, so this slice is only that job',
        );

        return $job;
    }

    /**
     * The audit flags the script declares, read from the constant itself.
     *
     * @return list<string>
     */
    private function auditArguments(): array
    {
        $source  = (string) file_get_contents(self::SCRIPT);
        $matches = [];

        self::assertSame(
            1,
            preg_match('/const AUDIT_ARGUMENTS = \[(.*?)\];/s', $source, $matches),
            'scripts/security-audit-check.php must declare AUDIT_ARGUMENTS — this test reads the '
            . 'declared flags rather than pattern-matching prose, and an absent constant is a '
            . 'silent pass otherwise.',
        );

        $declaration = $matches[1] ?? '';

        self::assertNotSame('', $declaration, 'AUDIT_ARGUMENTS matched but captured nothing.');

        $flags = [];
        $found = [];

        if (preg_match_all("/'([^']+)'/", $declaration, $found) > 0) {
            $flags = $found[1];
        }

        self::assertNotSame(
            [],
            $flags,
            'AUDIT_ARGUMENTS parsed to an empty list — the assertion below would be vacuous.',
        );

        return $flags;
    }

    /**
     * Count the constant string tokens whose value is exactly $wanted, in either
     * quoting style. Comments, docblocks and multi-word prose are not constant
     * strings, so documentation about the audit cannot inflate the count — and a
     * detector that matches its own documentation is not a detector.
     */
    private function countStringLiteralsEqualTo(string $source, string $wanted): int
    {
        $count = 0;

        foreach (token_get_all($source) as $token) {
            if (!is_array($token) || $token[0] !== T_CONSTANT_ENCAPSED_STRING) {
                continue;
            }

            if (trim($token[1], "'\"") === $wanted) {
                ++$count;
            }
        }

        return $count;
    }

    /**
     * The body of a declared function, comments removed, located by walking
     * `token_get_all()` so braces inside comments or strings cannot shift the
     * slice. Braced string interpolation counts toward the depth on both of
     * its opening arms: `{$…}` arrives as T_CURLY_OPEN and `${…}` as
     * T_DOLLAR_OPEN_CURLY_BRACES, and each is closed by a plain single-char
     * `}` token — counting only literal `'{'` let the first interpolation
     * closer end the body early (phlix-example-031), silently truncating
     * every substring assertion that consumes this helper. Fails loudly when
     * the function is absent — a renamed or deleted spawn function must
     * redden the suite, never make the spawn-site law silently vacuous.
     */
    private function functionBody(string $source, string $functionName): string
    {
        $tokens = token_get_all($source);
        $total  = count($tokens);

        for ($i = 0; $i < $total; $i++) {
            if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_FUNCTION) {
                continue;
            }

            $nameIndex = null;

            for ($j = $i + 1; $j < $total; $j++) {
                if (is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) {
                    $nameIndex = $j;
                    break;
                }
            }

            if (
                $nameIndex === null
                || !is_array($tokens[$nameIndex])
                || $tokens[$nameIndex][1] !== $functionName
            ) {
                continue;
            }

            $body    = '';
            $depth   = 0;
            $started = false;

            for ($k = $nameIndex + 1; $k < $total; $k++) {
                $token = $tokens[$k];

                if (is_array($token)) {
                    if ($started && $token[0] !== T_COMMENT && $token[0] !== T_DOC_COMMENT) {
                        $body .= $token[1];

                        // The interpolation openers below are array tokens,
                        // but the brace that CLOSES each of them is a plain
                        // '}' single-char token counted by the depth test
                        // further down. Increment here too (and only here —
                        // an interpolation cannot exist outside a started
                        // body) or the first '}' of "{$x}" would balance the
                        // function's own '{' and the slice would end early.
                        if (
                            $token[0] === T_CURLY_OPEN
                            || $token[0] === T_DOLLAR_OPEN_CURLY_BRACES
                        ) {
                            $depth++;
                        }
                    }

                    continue;
                }

                if ($token === '{') {
                    $depth++;
                    $started = true;

                    if ($depth > 1) {
                        $body .= $token;
                    }

                    continue;
                }

                if ($token === '}') {
                    $depth--;

                    if ($depth === 0) {
                        return trim($body);
                    }

                    $body .= $token;

                    continue;
                }

                if ($started) {
                    $body .= $token;
                }
            }

            self::fail(
                sprintf('Could not find the closing brace of %s() — unbalanced braces.', $functionName)
            );
        }

        self::fail(sprintf(
            'scripts/security-audit-check.php must declare %s() — that is the composer-audit '
            . 'spawn site this law pins. Renaming or deleting it must redden the suite, not '
            . 'make the spawn-site assertions vacuously green.',
            $functionName,
        ));
    }
}
