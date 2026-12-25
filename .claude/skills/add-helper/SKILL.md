---
name: add-helper
description: Add a public helper method to the enum traits, with tests for every enum style, a benchmark subject, docs and a changelog entry. Use when asked for a new enum method or helper.
---

# Add a public helper

1. **Name.** List the case names the method would shadow (method names are case-insensitive and
   win over `Enum::CASE()`). Reject single words that are common case names (`in`, `count`,
   `first`, `default`, `all`, `wrap`). Prefer two words. Note the shadowed names for the PR.
2. **Place.** Pick the trait by topic (Names, Values, Options, Lookups, Comparisons, Random,
   StaticCalls). Keep the order base, string, Collection, lookups.
3. **Logic.** Read from `Support\EnumIndex::of(self::class)`. Add a cached table there if the
   method needs new per-enum data. Never cache anything built from `label()` unless
   `hasDefaultLabels()` is true. No private trait methods.
4. **Types.** PHP 8.1 syntax. Add PHPDoc generics and shapes so PHPStan max passes.
5. **Docblock.** One summary line starting with a verb, then `@example` lines with real results
   for `DifficultyEnum`.
6. **Tests.** In `tests/Unit/`, cover `DifficultyEnum` (int), `StatusEnum` (string, PascalCase),
   `SizeEnum` (pure) and `EmptyEnum` where it matters. `it('can …')`, `it('throws …')`.
7. **Benchmark.** Add a subject to `benchmarks/PublicApiBench.php`.
8. **Docs.** Add the method to the README section of its trait and to `resources/boost/guidelines/core.blade.php`
   if apps would reach for it, then an `Added` line under `Unreleased` in CHANGELOG.md.
9. **Check.** `composer test`, `composer analyse`, `composer format`.
