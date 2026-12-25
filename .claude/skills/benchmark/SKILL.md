---
name: benchmark
description: Measure what a change costs with PHPBench, locally or from the benchmark workflow on a pull request, and compare implementation strategies with temporary experiments. Use when a change touches src/ or when asked whether something is faster.
---

# Benchmark a change

Read `benchmarks/README.md` first, it explains the harness.

## Before and after, locally

```bash
git worktree add ../enum-pro-base main && composer install -d ../enum-pro-base
composer install --working-dir=tools/phpbench
LEP_AUTOLOAD=$PWD/../enum-pro-base/vendor/autoload.php \
  tools/phpbench/vendor/bin/phpbench run --group=api --dump-file=before.xml
tools/phpbench/vendor/bin/phpbench run --group=api --dump-file=after.xml
php benchmarks/report.php after.xml before.xml
```

## On a pull request

The benchmark workflow runs on PHP 8.1 to 8.6. Read the results with
`gh run list --workflow benchmark --branch <branch>`, then
`gh run download <run-id>` and `php benchmarks/report.php after.xml before.xml` per PHP version.
Changes within ±5% are noise.

## Comparing strategies

1. Add `benchmarks/Experiments/<Topic>Bench.php` with `#[Bench\Groups(['experiments'])]`, a
   `benchCurrent` subject for today's code and one subject per candidate.
2. Push. The workflow runs experiments while the folder exists and bolds the fastest variant.
3. Apply the winner in `src/`, add a row to the Decisions table in `benchmarks/README.md`, and
   delete the experiment in the same pull request.
