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
the fastest variant. Apply the winner to `src/`, record the result below, and delete the
experiment, so only `PublicApiBench` stays.

## Decisions

Measured on GitHub's `ubuntu-latest` runners, PHP 8.1 to 8.5, December 2026. Times are for a
25-case enum, as a multiple of the code the package had before.

| Question | Result | Decision |
|---|---|---|
| Rebuild lists and maps on every call, or once per enum? | Cached: names 0.04–0.05×, `Enum::CASE()` 0.04×, `nameOf()` 0.04×, options about 0.004× | Build once in `Support\EnumIndex` |
| Cache in a static variable per trait method, or in one shared class? | The shared class costs 0.01–0.02 µs more per call | One shared class, it keeps helpers out of the enum's method table |
| Build with Collection methods or native arrays? | `pluck` 7–10×, `firstWhere` 13–20×, `mapWithKeys` 1.2×, `random` 1.2–3× slower than native | Native arrays inside, Collection only as a return type |
| `collect($array)` or `new Collection($array)`? | `new Collection` 0.84–0.89× | `new Collection` |
| `array_column()`, `foreach` or `array_map()` for a list? | `foreach` 1.05–1.16×, `array_map` 1.6–1.9× | `foreach` while building the index once, the difference no longer matters |
| Find by value with `tryFrom()` or a cached map? | `tryFrom()` 0.10–0.12×, cached map 0.04× | Cached map, it also serves pure enums |
| Find by name with `constant()` or a cached map? | `constant()` 0.25–0.28×, and it also returns plain class constants | Cached map |
| One random value from a value list or from `cases()`? | `array_rand(cases())` 0.27–0.34× | Pick from the cached values |
| Labels with `Str::headline()`? | 20–30× slower than `ucwords()`, and `VERY_EASY` becomes "V E R Y E A S Y" | Own headline formatter, cached per enum |
| Read `#[Label]` attributes with reflection on every call? | 1.3–1.4× the cost of building labels | Reflect once per enum and cache |
