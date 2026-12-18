<?php

/*
 * Compares the working tree against another git ref, on this machine, in one go.
 *
 *     php benchmarks/compare.php main
 *     php benchmarks/compare.php main --rounds=5 --group=creation
 *     php benchmarks/compare.php v4.0.0 --filter=TransformationBench
 *
 * The ref is checked out in .phpbench/worktrees/base. It gets this checkout's
 * vendor folder, phpbench.json and benchmarks folder, so both sides run the
 * same benchmark code against the same dependencies. Only the package source
 * differs. One exception: when the ref has its own
 * benchmarks/Support/PackageInternals.php, that file is kept, since it is the
 * seam that maps the benchmarks onto a version's internals.
 *
 * Both sides run in alternating order for several rounds (base, head, head,
 * base, ...), so a laptop warming up or throttling hits both sides equally.
 * Every iteration of every round becomes one sample. The report shows the
 * median per side, the difference and a Mann-Whitney U p-value.
 *
 * A subject only gets a verdict when all three hold:
 * - p < 0.01, so the two sets of samples really differ,
 * - every round moved in the same direction, so one noisy round cannot decide,
 * - the difference is at least the threshold: 3% by default (--threshold=5),
 *   8% for subjects in the `cold` group (--cold-threshold=10).
 *
 * The thresholds exist because two folders with identical code still differ by
 * a few percent on some subjects, consistently across rounds. Single shot cold
 * subjects showed up to 6%. Run `php benchmarks/compare.php HEAD` once to see
 * that floor on your machine.
 */

$root = dirname(__DIR__);

[$ref, $rounds, $threshold, $coldThreshold, $phpbenchArguments] = parseArguments(array_slice($argv, 1));

$sha = trim(run(['git', 'rev-parse', '--verify', "{$ref}^{commit}"], $root));
$headLabel = 'working tree';
$baseLabel = "{$ref} (".substr($sha, 0, 8).')';

$worktree = "{$root}/.phpbench/worktrees/base";
$dumps = "{$root}/.phpbench/compare/".date('Ymd-His');

prepareWorktree($root, $worktree, $sha);

if (! is_dir($dumps)) {
    mkdir($dumps, 0777, true);
}

$samples = ['base' => [], 'head' => []];
$coldKeys = [];

for ($round = 1; $round <= $rounds; $round++) {
    $order = $round % 2 === 1 ? ['base', 'head'] : ['head', 'base'];

    foreach ($order as $side) {
        $directory = $side === 'base' ? $worktree : $root;
        $label = $side === 'base' ? $baseLabel : $headLabel;
        $dumpFile = "{$dumps}/{$side}-{$round}.xml";

        fwrite(STDERR, "Round {$round}/{$rounds}: {$label}\n");

        runPhpbench($directory, $phpbenchArguments, $dumpFile);

        [$roundSamples, $roundColdKeys] = readSamples($dumpFile);

        foreach ($roundSamples as $key => $times) {
            $samples[$side][$key][$round] = $times;
        }

        $coldKeys = [...$coldKeys, ...$roundColdKeys];
    }
}

printReport($samples, array_unique($coldKeys), $baseLabel, $headLabel, $rounds, $threshold, $coldThreshold);

fwrite(STDERR, "\nRaw results: {$dumps}\n");

/**
 * @param array<int, string> $arguments
 * @return array{0: string, 1: int, 2: float, 3: float, 4: array<int, string>}
 */
function parseArguments(array $arguments): array
{
    $ref = null;
    $rounds = 3;
    $threshold = 3.0;
    $coldThreshold = 8.0;
    $phpbenchArguments = [];

    foreach ($arguments as $argument) {
        if (str_starts_with($argument, '--rounds=')) {
            $rounds = max(1, (int) substr($argument, strlen('--rounds=')));

            continue;
        }

        if (str_starts_with($argument, '--cold-threshold=')) {
            $coldThreshold = abs((float) substr($argument, strlen('--cold-threshold=')));

            continue;
        }

        if (str_starts_with($argument, '--threshold=')) {
            $threshold = abs((float) substr($argument, strlen('--threshold=')));

            continue;
        }

        if ($ref === null && ! str_starts_with($argument, '-')) {
            $ref = $argument;

            continue;
        }

        $phpbenchArguments[] = $argument;
    }

    if ($ref === null) {
        fwrite(STDERR, "Usage: php benchmarks/compare.php <ref> [--rounds=3] [--threshold=3] [--cold-threshold=8] [phpbench options]\n");

        exit(1);
    }

    $selectsSubjects = array_filter(
        $phpbenchArguments,
        fn (string $argument) => str_starts_with($argument, '--group') || str_starts_with($argument, '--filter'),
    );

    if ($selectsSubjects === []) {
        $phpbenchArguments[] = '--group=suite';
    }

    return [$ref, $rounds, $threshold, $coldThreshold, $phpbenchArguments];
}

function prepareWorktree(string $root, string $worktree, string $sha): void
{
    if (! is_dir($worktree)) {
        fwrite(STDERR, "Creating worktree in {$worktree}\n");

        run(['git', 'worktree', 'add', '--detach', '--force', $worktree, $sha], $root);
    }

    run(['git', 'checkout', '--detach', '--force', $sha], $worktree);
    run(['git', 'clean', '-fdq', '-e', 'vendor'], $worktree);

    run(['rm', '-rf', "{$worktree}/benchmarks"], $root);
    run(['cp', '-R', "{$root}/benchmarks", "{$worktree}/benchmarks"], $root);
    run(['cp', "{$root}/phpbench.json", "{$worktree}/phpbench.json"], $root);

    $internals = 'benchmarks/Support/PackageInternals.php';

    if (refHasFile($worktree, $sha, $internals)) {
        run(['git', 'checkout', $sha, '--', $internals], $worktree);
    }

    if (! is_dir("{$worktree}/vendor")) {
        fwrite(STDERR, "Copying vendor into the worktree\n");

        $cloneFlag = PHP_OS_FAMILY === 'Darwin' ? '-Rc' : '-R';

        run(['cp', $cloneFlag, "{$root}/vendor", "{$worktree}/vendor"], $root);
    }

    $composer = getenv('COMPOSER_BINARY') ?: trim(run(['which', 'composer'], $root));

    run([PHP_BINARY, $composer, 'dump-autoload', '--quiet', '--no-interaction'], $worktree);
}

function refHasFile(string $directory, string $sha, string $path): bool
{
    exec(implode(' ', array_map('escapeshellarg', ['git', '-C', $directory, 'cat-file', '-e', "{$sha}:{$path}"])).' 2>/dev/null', $output, $exitCode);

    return $exitCode === 0;
}

/**
 * @param array<int, string> $arguments
 */
function runPhpbench(string $directory, array $arguments, string $dumpFile): void
{
    $command = [
        PHP_BINARY,
        'vendor/bin/phpbench',
        'run',
        ...$arguments,
        '--progress=none',
        "--dump-file={$dumpFile}",
    ];

    $output = [];

    exec('cd '.escapeshellarg($directory).' && '.implode(' ', array_map('escapeshellarg', $command)).' 2>&1', $output, $exitCode);

    if ($exitCode !== 0 || ! file_exists($dumpFile)) {
        fwrite(STDERR, implode("\n", $output)."\n");
        fwrite(STDERR, "PHPBench failed in {$directory}. Subjects that errored are left out of the report.\n");
    }
}

/**
 * @return array{
 *     0: array<string, array<int, float>>,
 *     1: array<int, string>
 * } time per revolution in microseconds per subject variant, and the variants in the `cold` group
 */
function readSamples(string $dumpFile): array
{
    if (! file_exists($dumpFile)) {
        return [[], []];
    }

    $xml = simplexml_load_file($dumpFile);
    $samples = [];
    $coldKeys = [];

    foreach ($xml->xpath('//benchmark') as $benchmark) {
        $class = substr(strrchr((string) $benchmark['class'], '\\'), 1);

        foreach ($benchmark->subject as $subject) {
            $isCold = $subject->xpath('group[@name="cold"]') !== [];

            foreach ($subject->variant as $variant) {
                $set = (string) $variant->{'parameter-set'}['name'];
                $key = "{$class}::{$subject['name']}".($set === '' ? '' : " [{$set}]");

                if ($isCold) {
                    $coldKeys[] = $key;
                }

                foreach ($variant->iteration as $iteration) {
                    $samples[$key][] = (float) $iteration['time-avg'];
                }
            }
        }
    }

    return [$samples, $coldKeys];
}

/**
 * @param array{
 *     base: array<string, array<int, array<int, float>>>,
 *     head: array<string, array<int, array<int, float>>>
 * } $samples times per subject, per round
 * @param array<int, string> $coldKeys
 */
function printReport(
    array $samples,
    array $coldKeys,
    string $baseLabel,
    string $headLabel,
    int $rounds,
    float $threshold,
    float $coldThreshold,
): void {
    $keys = array_unique([...array_keys($samples['base']), ...array_keys($samples['head'])]);

    $rows = [['subject', 'base', 'head', 'diff', 'p', 'rounds', '']];

    foreach ($keys as $key) {
        $baseRounds = $samples['base'][$key] ?? [];
        $headRounds = $samples['head'][$key] ?? [];
        $base = array_merge(...array_values($baseRounds));
        $head = array_merge(...array_values($headRounds));

        if ($base === [] || $head === []) {
            $rows[] = [$key, formatTime($base), formatTime($head), '', '', '', $base === [] ? 'only in head' : 'only in base'];

            continue;
        }

        $baseMedian = median($base);
        $headMedian = median($head);
        $difference = ($headMedian - $baseMedian) / $baseMedian * 100;
        $pValue = mannWhitneyPValue($base, $head);
        $roundDirections = roundDirections($baseRounds, $headRounds);
        $roundsAgree = count(array_unique(str_split($roundDirections))) === 1;

        $verdict = match (true) {
            $pValue >= 0.01 => '',
            ! $roundsAgree => '',
            abs($difference) < (in_array($key, $coldKeys, true) ? $coldThreshold : $threshold) => '',
            $difference < 0 => 'faster',
            default => 'slower',
        };

        $rows[] = [
            $key,
            formatTime($base),
            formatTime($head),
            sprintf('%+.1f%%', $difference),
            sprintf('%.3f', $pValue),
            $roundDirections,
            $verdict,
        ];
    }

    $widths = [];

    foreach ($rows as $row) {
        foreach ($row as $column => $value) {
            $widths[$column] = max($widths[$column] ?? 0, mb_strlen($value));
        }
    }

    echo "\nbase: {$baseLabel}\nhead: {$headLabel}\nrounds: {$rounds}, times are medians per revolution\n\n";

    foreach ($rows as $index => $row) {
        $cells = [];

        foreach ($row as $column => $value) {
            $cells[] = $column === 0
                ? str_pad($value, $widths[$column])
                : str_pad($value, $widths[$column], ' ', STR_PAD_LEFT);
        }

        echo rtrim(implode('  ', $cells))."\n";

        if ($index === 0) {
            echo str_repeat('-', array_sum($widths) + 2 * (count($widths) - 1))."\n";
        }
    }

    echo "\nThe rounds column shows per round whether head was faster (-) or slower (+).\n";
    echo "A verdict needs p < 0.01, all rounds in the same direction and at least {$threshold}% difference\n";
    echo "({$coldThreshold}% for subjects in the cold group).\n";
}

/**
 * @param array<int, array<int, float>> $baseRounds
 * @param array<int, array<int, float>> $headRounds
 */
function roundDirections(array $baseRounds, array $headRounds): string
{
    $directions = '';

    foreach ($baseRounds as $round => $baseTimes) {
        if (! isset($headRounds[$round])) {
            continue;
        }

        $directions .= median($headRounds[$round]) < median($baseTimes) ? '-' : '+';
    }

    return $directions;
}

/**
 * @param array<int, float> $samples
 */
function formatTime(array $samples): string
{
    if ($samples === []) {
        return '-';
    }

    $microseconds = median($samples);

    return $microseconds >= 1000
        ? sprintf('%.3fms', $microseconds / 1000)
        : sprintf('%.3fμs', $microseconds);
}

/**
 * @param array<int, float> $values
 */
function median(array $values): float
{
    sort($values);

    $count = count($values);
    $middle = intdiv($count, 2);

    return $count % 2 === 1
        ? $values[$middle]
        : ($values[$middle - 1] + $values[$middle]) / 2;
}

/**
 * Two sided Mann-Whitney U test with the normal approximation and a tie
 * correction. Fine from about eight samples per side, which three rounds of
 * five iterations comfortably exceed.
 *
 * @param array<int, float> $first
 * @param array<int, float> $second
 */
function mannWhitneyPValue(array $first, array $second): float
{
    $firstCount = count($first);
    $secondCount = count($second);
    $total = $firstCount + $secondCount;

    $values = [];

    foreach ($first as $value) {
        $values[] = [$value, 0];
    }

    foreach ($second as $value) {
        $values[] = [$value, 1];
    }

    usort($values, fn (array $a, array $b) => $a[0] <=> $b[0]);

    $ranks = [];
    $tieCorrection = 0.0;
    $index = 0;

    while ($index < $total) {
        $end = $index;

        while ($end + 1 < $total && $values[$end + 1][0] === $values[$index][0]) {
            $end++;
        }

        $tiedCount = $end - $index + 1;
        $tieCorrection += $tiedCount ** 3 - $tiedCount;

        for ($position = $index; $position <= $end; $position++) {
            $ranks[$position] = ($index + $end) / 2 + 1;
        }

        $index = $end + 1;
    }

    $firstRankSum = 0.0;

    foreach ($values as $position => [, $group]) {
        if ($group === 0) {
            $firstRankSum += $ranks[$position];
        }
    }

    $u = $firstRankSum - $firstCount * ($firstCount + 1) / 2;
    $mean = $firstCount * $secondCount / 2;
    $variance = $firstCount * $secondCount / 12 * (($total + 1) - $tieCorrection / ($total * ($total - 1)));

    if ($variance <= 0) {
        return 1.0;
    }

    $z = (abs($u - $mean) - 0.5) / sqrt($variance);

    return min(1.0, 2 * (1 - normalCdf(max(0.0, $z))));
}

function normalCdf(float $z): float
{
    // Abramowitz and Stegun 7.1.26, accurate to about 1e-7.
    $t = 1 / (1 + 0.2316419 * $z);
    $density = exp(-$z * $z / 2) / sqrt(2 * M_PI);
    $polynomial = $t * (0.319381530 + $t * (-0.356563782 + $t * (1.781477937 + $t * (-1.821255978 + $t * 1.330274429))));

    return 1 - $density * $polynomial;
}

/**
 * @param array<int, string> $command
 */
function run(array $command, string $directory): string
{
    $output = [];

    exec('cd '.escapeshellarg($directory).' && '.implode(' ', array_map('escapeshellarg', $command)).' 2>&1', $output, $exitCode);

    if ($exitCode !== 0) {
        fwrite(STDERR, implode("\n", $output)."\n");
        fwrite(STDERR, 'Command failed: '.implode(' ', $command)."\n");

        exit(1);
    }

    return implode("\n", $output);
}
