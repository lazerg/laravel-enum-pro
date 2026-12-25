# Benchmarks

`PublicApiBench` calls every public method of the package on enums of 5, 25 and 100 cases
(int-backed) and 25 cases (string-backed). Its only job is to show what a change costs.

## On a pull request

Every pull request that touches `src/`, `benchmarks/` or `composer.json` runs the
[benchmark workflow](../.github/workflows/benchmark.yml) on PHP 8.1 to 8.5. Each job measures
the base branch first and the pull request second, with the same benchmark code on both sides,
and writes a before → after table to its job summary. The raw PHPBench XML is attached to the
run as an artifact.

A subject that only exists in the pull request shows as `(new)`. Changes within ±5% are noise
on shared runners.

## Locally

```bash
composer bench                                        # every public method, this checkout
php benchmarks/report.php after.xml before.xml        # render two XML dumps as a comparison
```

To compare against another checkout, point `LEP_AUTOLOAD` at its autoloader:

```bash
git worktree add ../enum-pro-main main && composer install -d ../enum-pro-main
LEP_AUTOLOAD=$PWD/../enum-pro-main/vendor/autoload.php \
  tools/phpbench/vendor/bin/phpbench run --group=api --dump-file=before.xml
tools/phpbench/vendor/bin/phpbench run --group=api --dump-file=after.xml
php benchmarks/report.php after.xml before.xml
```

PHPBench lives in `tools/phpbench` with its own `composer.json`, so it never constrains the
package's dependency matrix. `composer bench` installs it on first use.

## Trying an idea

To compare implementation strategies, add a class to `benchmarks/Experiments/` with
`#[Bench\Groups(['experiments'])]`, name the current code's subject `benchCurrent` and the
candidates anything else. The workflow runs the experiments while the folder exists and bolds
the fastest variant. Apply the winner to `src/`, record the result in this file, and delete the
experiment, so only `PublicApiBench` stays.
