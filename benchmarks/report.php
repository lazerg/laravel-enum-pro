<?php

declare(strict_types=1);

/*
 * Renders PHPBench XML dumps as Markdown tables, for the GitHub job summary.
 *
 *   php benchmarks/report.php after.xml               one run
 *   php benchmarks/report.php after.xml before.xml    before vs after, with the change in percent
 *
 * A cell is the median over iterations of the average time per call, in microseconds. In an
 * experiment, a class that names the current code benchCurrent, the fastest variant is bold.
 */

$after = isset($argv[1]) ? load($argv[1]) : null;
$before = isset($argv[2]) && is_file($argv[2]) ? load($argv[2]) : null;

if ($after === null) {
    fwrite(STDERR, "Usage: php benchmarks/report.php after.xml [before.xml]\n");
    exit(1);
}

echo $before === null
    ? "PHP {$after['php']}. Microseconds per call, median of iterations. Fastest variant in bold.\n"
    : "PHP {$after['php']}. Microseconds per call, median of iterations: before → after (change). "
        ."Changes within ±5% are noise on shared runners.\n";

foreach ($after['benchmarks'] as $benchmark => $subjects) {
    $sets = array_keys(array_merge(...array_values($subjects)));

    echo "\n#### {$benchmark}\n\n| Subject | ".implode(' | ', $sets)." |\n|---|".str_repeat('---:|', count($sets))."\n";

    $fastest = [];
    $experiment = isset($subjects['benchCurrent']);

    foreach ($sets as $set) {
        $times = array_filter(array_map(fn (array $results) => $results[$set] ?? null, $subjects), 'is_float');
        $fastest[$set] = $times === [] ? null : min($times);
    }

    foreach ($subjects as $subject => $results) {
        $cells = [];

        foreach ($sets as $set) {
            $time = $results[$set] ?? null;
            $old = $before['benchmarks'][$benchmark][$subject][$set] ?? null;

            $cells[] = match (true) {
                ! is_float($time) => 'error',
                $before !== null => compare($old, $time),
                $experiment && $time === $fastest[$set] => '**'.format($time).'**',
                default => format($time),
            };
        }

        echo '| '.preg_replace('/^bench/', '', $subject).' | '.implode(' | ', $cells)." |\n";
    }
}

/**
 * @return array{php: string, benchmarks: array<string, array<string, array<string, float|string>>>}
 */
function load(string $file): array
{
    $xml = simplexml_load_file($file) ?: throw new RuntimeException("Cannot read {$file}");
    $benchmarks = [];

    foreach ($xml->suite->benchmark as $benchmark) {
        $class = (string) $benchmark['class'];
        $name = substr($class, strrpos($class, '\\') + 1);

        foreach ($benchmark->subject as $subject) {
            foreach ($subject->variant as $variant) {
                $times = [];

                foreach ($variant->iteration as $iteration) {
                    $times[] = (float) $iteration['time-avg'];
                }

                $set = (string) $variant->{'parameter-set'}['name'];
                $benchmarks[$name][(string) $subject['name']][$set] = $times === [] ? 'error' : median($times);
            }
        }
    }

    $php = '?';

    foreach ($xml->suite->env->php->value ?? [] as $value) {
        if ((string) $value['name'] === 'version') {
            $php = (string) $value;
        }
    }

    return ['php' => $php, 'benchmarks' => $benchmarks];
}

function median(array $values): float
{
    sort($values);
    $middle = intdiv(count($values), 2);

    return count($values) % 2 ? $values[$middle] : ($values[$middle - 1] + $values[$middle]) / 2;
}

function format(float $microseconds): string
{
    return number_format($microseconds, $microseconds < 10 ? 3 : 1);
}

function compare(float|string|null $before, float $after): string
{
    if (! is_float($before)) {
        return format($after).' (new)';
    }

    $change = $before > 0 ? ($after - $before) / $before * 100 : 0.0;
    $label = abs($change) < 5 ? '≈' : sprintf('%+.0f%%', $change);

    return format($before).' → '.format($after).' ('.$label.')';
}
