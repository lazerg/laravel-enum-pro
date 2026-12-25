---
name: support-laravel-version
description: Add support for a new Laravel major version (constraints, Testbench, CI matrix, docs). Use when Laravel releases a new major or Dependabot widens illuminate/support.
---

# Support a new Laravel major

1. **Constraints.** In composer.json add `|^N.0` to `illuminate/support` and
   `|^(N-2).0` to `orchestra/testbench`. Testbench majors trail Laravel's by two. Widen
   `pestphp/pest` if the new Testbench needs a newer PHPUnit.
2. **PHP floor.** Read the PHP constraint of `illuminate/support` N.0 on Packagist
   (`curl -s https://repo.packagist.org/p2/illuminate/support.json`).
3. **Matrix.** In `.github/workflows/tests.yml` add `'N'` to `laravel`, exclude PHP versions
   below its floor, add a `lowest` job on that floor, and move the experimental next-PHP job to
   Laravel N.
4. **Run it.** Push a branch and read every job of the tests workflow. Fix code only with APIs
   that still exist in Laravel 9, or guard them.
5. **Docs.** Update the support table in README.md, AGENTS.md ("Laravel 9 to N") and
   `Unreleased` in CHANGELOG.md.
