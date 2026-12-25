# Contributing

Thanks for helping. Bug reports, docs fixes, new helpers and benchmarks are all welcome.

## Before you start

- **Bugs**: open an issue with the bug form. A minimal enum and the failing call get the fastest fix.
- **New helpers**: open a feature request first, so the name and behaviour are agreed before code
  is written. See [Adding a public method](#adding-a-public-method) for what a good proposal covers.
- **Security problems**: never in a public issue, see [SECURITY.md](SECURITY.md).

## Setup

You need PHP 8.1 or newer and Composer.

```bash
git clone https://github.com/lazerg/laravel-enum-pro.git
cd laravel-enum-pro
composer install
```

## Checks

Run these before you push. CI runs the same commands on every supported PHP and Laravel version.

| Command | What it does |
|---|---|
| `composer test` | Runs the Pest suite |
| `composer analyse` | Runs PHPStan |
| `composer format` | Fixes code style with Laravel Pint |
| `composer bench` | Benchmarks every public method with PHPBench |

## Rules for changes

- **Keep the public API stable.** Every public method keeps its name, signature and return value.
  A behaviour change needs a note in [UPGRADING.md](UPGRADING.md) and a major release.
- **Test every change.** Pest with `it('can …')` for behaviour and `it('throws …')` for failures.
  Cover int-backed, string-backed and pure enums when the method treats them differently.
- **Mind performance.** Methods run on hot paths (tables, selects, API resources). A pull request
  that touches `src/` gets a benchmark job summary comparing it with `main`, check it.
- **Document it.** Public changes go in the README and under `Unreleased` in
  [CHANGELOG.md](CHANGELOG.md).

## Adding a public method

Every method the trait adds lives in the enum's own method table, which has two consequences.

1. PHP method names are case-insensitive. A method named `in()` breaks `Direction::IN()` for an
   enum with a case `IN`, because PHP calls the method instead of `__callStatic`. Prefer names
   that are unlikely case names (two words, like `isIn()`) and list the risk in the proposal.
2. A user's enum may already define a method with the same name, and theirs wins over the
   trait's. So shared logic goes in `src/Support`, and the package only calls its own public
   methods where an override should count, like `label()`.

## Working with AI agents

The repository is set up for coding agents. [AGENTS.md](AGENTS.md) holds the project rules, which
Codex, Cursor, Copilot, Jules, Zed and Claude Code read on their own. `.claude/skills/` has
step-by-step workflows for a new helper, a bug fix, a benchmark and a new Laravel version.
Maintainers can mention `@claude` in an issue or pull request once a `CLAUDE_CODE_OAUTH_TOKEN`
or `ANTHROPIC_API_KEY` secret is set.

You are responsible for every line you submit, so review the diff and run the checks yourself.

## Pull requests

- One topic per pull request, with a clear title and the issue it closes.
- Fill in the template checklist.
- Keep commits focused. The maintainer squashes or rebases when merging.

## Releasing

Maintainers release from `main` after merging.

1. Pick the version by [Semantic Versioning](https://semver.org): a patch for fixes, a minor for
   new helpers or a new PHP or Laravel version, a major for anything that needs UPGRADING.md.
2. Rename `Unreleased` in CHANGELOG.md to the version and date, and add its compare link.
3. On a new major, update `extra.branch-alias` in composer.json and the versioning table in the
   README.
4. Tag `vX.Y.Z` on `main` and publish a GitHub release with generated notes. Packagist picks up
   the tag on its own.
