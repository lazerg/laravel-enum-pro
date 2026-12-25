---
name: fix-bug
description: Reproduce a reported bug with a failing Pest test, fix it with the smallest change, and record it in the changelog. Use when working on a bug report or a GitHub issue.
---

# Fix a bug

1. **Read the report.** Note the package, Laravel and PHP versions, the enum and the call.
   `gh issue view <number>` shows an issue.
2. **Reproduce first.** Write a failing test in `tests/Unit/` (or `tests/Feature/` when it needs
   Laravel). Reuse a fixture in `tests/Fixtures/` or add one for the enum style in the report.
   Run it and see it fail for the reported reason.
3. **Fix the cause** with the smallest change in `src/`. Keep every public signature. If the fix
   changes documented behaviour, stop and describe the trade-off instead.
4. **Check the other styles.** Run the same call against int-backed, string-backed and pure
   fixtures.
5. **Record it.** Add a `Fixed` line under `Unreleased` in CHANGELOG.md that names the method and
   the symptom.
6. **Check.** `composer test`, `composer analyse`, `composer format`. Mention `Fixes #<number>`
   in the pull request.
