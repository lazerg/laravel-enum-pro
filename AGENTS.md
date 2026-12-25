# AGENTS.md

Rules for coding agents working on this repository. People read [CONTRIBUTING.md](CONTRIBUTING.md),
which says the same in fewer words.

## What this is

`lazerg/laravel-enum-pro` adds helpers to native PHP enums in Laravel apps through traits.
`EnumPro` pulls in every trait, and each trait also works alone. It supports PHP 8.1 to 8.6 and
Laravel 9 to 13, and only requires `illuminate/support`.

## Commands

| Task | Command |
|---|---|
| Install | `composer install` |
| Tests | `composer test`, one file `vendor/bin/pest tests/Unit/EnumNamesTest.php`, one test `vendor/bin/pest --filter="part of its name"` |
| Types | `composer analyse` (PHPStan, max level) |
| Style | `composer format` (Pint, laravel preset) |
| Benchmarks | `composer bench` |

Run `composer test`, `composer analyse` and `composer format` before every commit. All three
must pass. CI runs the tests on every PHP and Laravel pair, so code that only works on the
newest versions fails there.

## Layout

```
src/
├── EnumPro.php                  every trait in one
├── EnumComparisons.php          is(), isNot(), isIn(), isNotIn()
├── EnumLookups.php              fromName(), tryFromName(), hasName(), hasValue(), coerce()
├── EnumNames.php                names(), namesToArray(), namesToString(), nameOf()
├── EnumOptions.php              label(), options(), selections(), getOption(), getOptions()
├── EnumRandom.php               random(), randomArray(), randomFirst()
├── EnumStaticCalls.php          Enum::CASE() and $case()
├── EnumValues.php               values(), valuesToArray(), valuesToString(), valueOf()
├── EnumProServiceProvider.php   registers both commands, auto-discovered
├── Attributes/Label.php         #[Label('...')] on a case
├── Console/
│   ├── AnnotateCommand.php      php artisan enum:annotate, tags inside the enums
│   ├── IdeHelperCommand.php     php artisan enum:ide-helper, a separate stub file
│   └── EnumScanner.php          finds the enums and builds the tags for both
├── Exceptions/                  all implement EnumProException
└── Support/                     internal, never used by apps
    ├── EnumIndex.php            per-enum lookup tables, built once
    └── Translator.php           finds the app's translator
tests/
├── Unit/                        traits without Laravel
├── Feature/                     with a Laravel app through Testbench: translations, Artisan
└── Fixtures/                    one enum per style, see below
benchmarks/                      PHPBench, see benchmarks/README.md
resources/boost/                 guidelines that Laravel Boost gives agents in apps using this package
```

Fixtures: `DifficultyEnum` (int, SCREAMING_SNAKE names), `StatusEnum` (string, PascalCase),
`SizeEnum` (pure), `PriorityEnum` (defines its own `label()`), `LabeledEnum` (`#[Label]`),
`EmptyEnum` (no cases). Add a fixture for a new style instead of changing an existing one.

## Compatibility

- Use PHP 8.1 syntax in `src/`. No typed class constants (8.3), `#[\Override]` (8.3), readonly
  classes (8.2), DNF types (8.2) or the pipe operator (8.5).
- Use APIs that exist in Laravel 9.0. For example `$this->components` in commands arrived in
  9.21, so commands use `$this->info()`, `$this->warn()` and `$this->error()`.
- Every public method keeps its name, signature and return value. A breaking change needs an
  entry in [UPGRADING.md](UPGRADING.md) and a major release.
- Versions follow Semantic Versioning, not Laravel's major version. The release steps are in
  [CONTRIBUTING.md](CONTRIBUTING.md#releasing).

## Adding a public method

1. **Check the name against case names.** PHP method names are case-insensitive and a method
   always wins over `__callStatic`. A static method named like a case silently changes what
   `Enum::CASE()` returns, an instance method makes it a fatal error. Avoid single words that are
   common case names (`in`, `out`, `count`, `first`, `default`, `all`, `none`, `wrap`). Two-word
   names are safest. Say in the pull request which case names the method shadows.
2. **Expect the user's enum to define a method of the same name.** Theirs wins. The package
   only calls its own public methods where that is the point: `label()` is the extension point,
   and derived methods build on the base method of the same trait (`names()` on
   `namesToArray()`). Everything else goes through `Support\EnumIndex`.
3. **Put shared logic in `Support`**, never in private trait methods. Those land in the
   user's enum, where they can clash with the user's own methods.
4. **Handle int-backed, string-backed and pure enums.** Pure enums use the case name wherever
   a backed enum uses the value. Values match the way array keys do, so `"3"` finds `3`.
5. **Add** tests for each enum style, a subject in `benchmarks/PublicApiBench.php`, a README
   section and an entry under `Unreleased` in CHANGELOG.md.

## Performance

- Build per-enum data once in `EnumIndex` and read the cached tables. Cases never change while
  PHP runs.
- Never cache what a user can override. `label()` may depend on the locale or anything else, so
  options are cached only while the enum keeps the package's own `label()`.
- Work with native arrays inside and use `Collection` only as a return type, created with
  `new Collection(...)`. Collection pipelines measured 7 to 20 times slower here.
- The benchmark workflow compares each pull request with its base branch on every PHP version.
  Read its job summary, and explain any slower public method in the pull request.
- To compare implementation strategies, add a temporary experiment as described in
  [benchmarks/README.md](benchmarks/README.md), apply the winner, record the result in its
  Decisions table, then delete the experiment.

## Code style

- Pint with the laravel preset, and `declare(strict_types=1);` in every PHP file.
- Inside a trait, order methods from base to derived: the base (an array method, or `label()`),
  then string methods, then Collection methods, then lookups.
- Every class, trait, enum and interface has a docblock of one or two lines that says what it
  is for and starts with a verb ("Finds…", "Builds…").
- Method docblocks only when the name and signature leave something out: a unit, what `null`
  means, a side effect, a rule. Public API methods keep one summary line plus `@example` lines,
  because IDEs show them on hover.
- Comments are English and short, explain why rather than what, use no colons in their text,
  stay under 100 characters per line, and never hold history or TODOs. Inline comments are rare.
- Keep PHPDoc type tags that add information (`list<string>`, `array{value: int|string}`,
  generics). PHPStan at max level depends on them.
- An array literal longer than 120 characters goes one item per line with a trailing comma.
- Exceptions extend an unchecked family (`LogicException`, `ValueError`) and implement
  `EnumProException`, so callers need no `@throws` and can catch them all at once.

## Tests

- Pest with `it('can …')` for behaviour and `it('throws …')` for failures, chained with `->and()`.
- Unit tests must run without Laravel. Anything that needs the container goes in `Feature/`.
- Pest runs as version 1 to 5 across the CI matrix, so use the syntax all of them share (no
  `arch()`, no `describe()`, no `pest()->extend()`). Never put closures in a dataset, Pest 1
  calls them itself.

## Pull requests

- One topic per pull request, with the template filled in.
- Commit messages are imperative and say what changes ("Add hasValue() to EnumLookups").
- Never commit `composer.lock`, `vendor/` or `.phpbench/`.
