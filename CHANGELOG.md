# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the package uses
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [14.0.0] - 2026-12-25

See [UPGRADING.md](UPGRADING.md) for the behaviour changes.

### Added

- `label()` on every case, with `#[Label('...')]` for custom text, translations from
  `lang/{locale}/enums.php` (`enums.{Enum}.{CASE}`), JSON translations, and an optional locale.
- `fromName()`, `tryFromName()`, `hasName()`, `hasValue()` and `coerce()` in the new
  `EnumLookups` trait.
- `is()`, `isNot()`, `isIn()` and `isNotIn()` in the new `EnumComparisons` trait.
- `php artisan enum:ide-helper` writes `_ide_helper_enums.php`, stubs that tell PhpStorm and
  PHPStan about `Enum::CASE()` calls without touching the enums (#14).
- `php artisan enum:annotate` writes the same `@method` tags into enum docblocks instead, with
  `--check` for CI.
- `EnumProException`, implemented by every exception, and `UnknownCaseNameException` for
  `fromName()`.
- PHP 8.6 support, tested on every PHP 8.1 to 8.6 and Laravel 9 to 13 pair, with the newest
  and the oldest dependencies.
- Laravel Boost guidelines for agents in apps that use the package.
- MIT `LICENSE` file, which the README and `composer.json` already referred to.
- Contributing guide, code of conduct, security policy, upgrade guide, issue forms, pull request
  template, code owners, Dependabot, release-note categories, AGENTS.md and agent skills.
- PHPBench suite covering every public method, and a workflow that benchmarks each pull request
  against its base branch on every supported PHP version.

### Changed

- Versions follow Semantic Versioning on their own, no longer Laravel's major version.
- Each enum's names, values, lookup maps and labels are built once per process. Existing methods
  are up to 98% faster, and lookups no longer slow down as enums grow.
- Options and selections use `label()`, so an enum's own `label()` changes them.
- Labels read naturally for PascalCase, camelCase and acronym case names.
- `valueOf()` also matches PascalCase names, dashes and missing separators, after the 13.0 rule.
- `nameOf()` and `getOption()` accept a case of the same enum and return `null` for values that
  are neither an int nor a string.
- `UndefinedCaseException` extends `BadMethodCallException` and names the enum in its message.
- Every source file declares strict types.

### Fixed

- Pure enums in `options()`, `optionsToArray()`, `selections()`, `selectionsToArray()`,
  `nameOf()`, `getOption()` and `Enum::CASE()` calls.
- `randomArray(0)` threw a `ValueError`, it now returns `[]`.
- `EnumRandom` used alone failed, because it relied on `EnumValues`.
- CI on PHP 8.1. Composer now refuses Carbon 2 because of its security advisories, and Laravel 9
  and 10, the only versions that run on PHP 8.1, need Carbon 2.

## [13.0.0] - 2026-08-06

### Added

- Laravel 13 support.

## [0.7.0] - 2026-01-28

### Added

- `TooManyRandomValuesException` when `random()` asks for more values than the enum has.
- `UndefinedCaseException` when a magic static call names a case that does not exist.
- Docblocks with examples on every method, and a CI matrix for PHP 8.1 to 8.5.

### Changed

- `getOptions()` returns an array instead of a Collection.
- `nameOf()` and `getOption()` return `null` for an unknown value instead of failing.

### Removed

- Laravel 6, 7 and 8 support.

## [0.6.0] - 2025-04-12

### Added

- Laravel 12 support.

## [0.5.2] - 2024-05-04

### Added

- Laravel 11 support.

## [0.5.1] - 2023-08-31

### Added

- `valueOf()` to get a case value by its name.

## [0.5.0] - 2023-02-15

### Added

- Laravel 10 support.

## [0.4.1] - 2022-09-23

### Added

- Test suite running on GitHub Actions.

## [0.4.0] - 2022-09-23

### Added

- `nameOf()` to get a case name by its value.

## [0.3.4] - 2022-05-13

### Added

- `getOption()` and `getOptions()`.

## [0.3.3] - 2022-04-10

### Added

- `selections()` and `selectionsToArray()`.

## [0.3.2] - 2022-03-29

### Fixed

- `valuesToString()`.

## [0.3.1] - 2022-03-28

### Fixed

- `randomFirst()` return type.

## [0.3.0] - 2022-03-04

### Added

- Magic static calls returning a case value, like `Difficulty::MEDIUM()`.

## [0.2.0] - 2022-03-03

### Added

- Support for more Laravel versions.

## [0.1.0] - 2022-03-01

### Added

- First release.

[Unreleased]: https://github.com/lazerg/laravel-enum-pro/compare/v14.0.0...HEAD
[14.0.0]: https://github.com/lazerg/laravel-enum-pro/compare/v13.0.0...v14.0.0
[13.0.0]: https://github.com/lazerg/laravel-enum-pro/compare/v0.7.0...v13.0.0
[0.7.0]: https://github.com/lazerg/laravel-enum-pro/compare/v0.6.0...v0.7.0
[0.6.0]: https://github.com/lazerg/laravel-enum-pro/compare/v0.5.2...v0.6.0
[0.5.2]: https://github.com/lazerg/laravel-enum-pro/compare/v0.5.1...v0.5.2
[0.5.1]: https://github.com/lazerg/laravel-enum-pro/compare/v0.5.0...v0.5.1
[0.5.0]: https://github.com/lazerg/laravel-enum-pro/compare/v0.4.1...v0.5.0
[0.4.1]: https://github.com/lazerg/laravel-enum-pro/compare/v0.4.0...v0.4.1
[0.4.0]: https://github.com/lazerg/laravel-enum-pro/compare/v0.3.4...v0.4.0
[0.3.4]: https://github.com/lazerg/laravel-enum-pro/compare/v0.3.3...v0.3.4
[0.3.3]: https://github.com/lazerg/laravel-enum-pro/compare/v0.3.2...v0.3.3
[0.3.2]: https://github.com/lazerg/laravel-enum-pro/compare/v0.3.1...v0.3.2
[0.3.1]: https://github.com/lazerg/laravel-enum-pro/compare/v0.3.0...v0.3.1
[0.3.0]: https://github.com/lazerg/laravel-enum-pro/compare/v0.2.1...v0.3.0
[0.2.0]: https://github.com/lazerg/laravel-enum-pro/compare/v0.1.1...v0.2.0
[0.1.0]: https://github.com/lazerg/laravel-enum-pro/releases/tag/v0.1.0
