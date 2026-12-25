# Laravel Enum Pro

![Laravel Enum Pro](./wallpaper/wallpaper.png)

[![Latest Version](https://img.shields.io/packagist/v/lazerg/laravel-enum-pro.svg?style=flat-square)](https://packagist.org/packages/lazerg/laravel-enum-pro)
[![PHP Version](https://img.shields.io/packagist/php-v/lazerg/laravel-enum-pro?style=flat-square)](https://packagist.org/packages/lazerg/laravel-enum-pro)
[![Tests](https://img.shields.io/github/actions/workflow/status/lazerg/laravel-enum-pro/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/lazerg/laravel-enum-pro/actions/workflows/tests.yml)
[![Total Downloads](https://img.shields.io/packagist/dt/lazerg/laravel-enum-pro?style=flat-square)](https://packagist.org/packages/lazerg/laravel-enum-pro)
[![License](https://img.shields.io/packagist/l/lazerg/laravel-enum-pro?style=flat-square)](LICENSE)

Labels, translations, lookups, comparisons, select options, random values and `Enum::CASE()`
calls for native PHP enums in Laravel. Add one trait and every enum gets them, whether it is
int-backed, string-backed or pure, and whatever style its case names use. Lookup tables are
built once per enum, so the helpers stay fast inside loops.

- [Requirements](#requirements)
- [Installation](#installation)
- [Quick start](#quick-start)
- [Labels and translations](#labels-and-translations)
- [Options for forms](#options-for-forms)
- [Names and values](#names-and-values)
- [Finding cases](#finding-cases)
- [Comparing cases](#comparing-cases)
- [Random values](#random-values)
- [Calling cases as methods](#calling-cases-as-methods)
- [IDE and PHPStan support](#ide-and-phpstan-support)
- [Picking single traits](#picking-single-traits)
- [Exceptions](#exceptions)
- [Performance](#performance)
- [AI agents](#ai-agents)
- [Versioning](#versioning)
- [Contributing](#contributing)

## Requirements

| PHP | Laravel |
|---|---|
| 8.1 to 8.6 | 9 to 13 |

CI runs the tests on every PHP and Laravel pair that installs, with the newest and the oldest
dependencies.

## Installation

```bash
composer require lazerg/laravel-enum-pro
```

## Quick start

```php
use Lazerg\LaravelEnumPro\EnumPro;

enum DifficultyEnum: int
{
    use EnumPro;

    case VERY_EASY = 1;
    case EASY = 2;
    case MEDIUM = 3;
    case STRONG = 4;
    case VERY_STRONG = 5;
}
```

```php
DifficultyEnum::MEDIUM();                 // 3
DifficultyEnum::MEDIUM->label();          // 'Medium'
DifficultyEnum::optionsToArray();         // [1 => 'Very Easy', 2 => 'Easy', 3 => 'Medium', ...]
DifficultyEnum::coerce('3');              // DifficultyEnum::MEDIUM, from request input
DifficultyEnum::MEDIUM->isIn([3, 4]);     // true
DifficultyEnum::valueOf('very strong');   // 5
DifficultyEnum::randomFirst();            // 2
```

Pure enums work the same way, with case names standing in for the values they do not have.

## Labels and translations

Every case has a label. By default it is a headline made from the case name, and any naming style
works: `VERY_EASY`, `VeryEasy`, `veryEasy` and `very_easy` all become "Very Easy", and
`HTTPError` becomes "HTTP Error".

```php
DifficultyEnum::VERY_EASY->label(); // 'Very Easy'
```

Set a label of your own with the `#[Label]` attribute:

```php
use Lazerg\LaravelEnumPro\Attributes\Label;

enum OrderStatus: string
{
    use EnumPro;

    case Pending = 'pending';

    #[Label('On its way')]
    case Shipped = 'shipped';
}

OrderStatus::Shipped->label(); // 'On its way'
```

Translate labels in `lang/{locale}/enums.php`, keyed by the enum class and then the case name:

```php
// lang/uz/enums.php
return [
    OrderStatus::class => [
        'Pending' => 'Kutilmoqda',
        'Shipped' => "Yo'lda",
    ],
];
```

```php
app()->setLocale('uz');

OrderStatus::Shipped->label();     // "Yo'lda"
OrderStatus::Shipped->label('en'); // 'On its way', any locale on demand
```

Labels without an entry there still pass through the translator, so JSON translation files
(`lang/uz.json` with `"On its way": "Yo'lda"`) work too. The current locale's files come first,
then the fallback locale's `enums.php`. Labels are cached per enum and locale until the app gets
a new translator instance.

For full control, define `label()` in the enum. Every option method below then uses it:

```php
enum Priority: int
{
    use EnumPro;

    case LOW = 1;
    case HIGH = 2;

    public function label(): string
    {
        return match ($this) {
            self::LOW => 'Can wait',
            self::HIGH => 'Urgent',
        };
    }
}
```

## Options for forms

```php
// [1 => 'Very Easy', 2 => 'Easy', 3 => 'Medium', 4 => 'Strong', 5 => 'Very Strong']
DifficultyEnum::optionsToArray();

// The same as a Collection
DifficultyEnum::options();

// [['value' => 1, 'display' => 'Very Easy'], ['value' => 2, 'display' => 'Easy'], ...]
DifficultyEnum::selectionsToArray();

// The same as a Collection
DifficultyEnum::selections();

// 'Very Strong', or null for an unknown value
DifficultyEnum::getOption(5);

// ['Medium', 'Very Strong'], in declaration order, unknown values skipped
DifficultyEnum::getOptions([5, 3]);
```

```blade
<select name="difficulty">
    @foreach (DifficultyEnum::optionsToArray() as $value => $label)
        <option value="{{ $value }}">{{ $label }}</option>
    @endforeach
</select>
```

## Names and values

```php
DifficultyEnum::namesToArray();     // ['VERY_EASY', 'EASY', 'MEDIUM', 'STRONG', 'VERY_STRONG']
DifficultyEnum::namesToString();    // 'VERY_EASY, EASY, MEDIUM, STRONG, VERY_STRONG'
DifficultyEnum::names();            // Collection of the names
DifficultyEnum::nameOf(3);          // 'MEDIUM', or null for an unknown value

DifficultyEnum::valuesToArray();    // [1, 2, 3, 4, 5]
DifficultyEnum::valuesToString();   // '1,2,3,4,5'
DifficultyEnum::values();           // Collection of the values
DifficultyEnum::valueOf('MEDIUM');  // 3
```

`valueOf()` ignores case, spaces, dashes and underscores, so `'medium'`, `'Very strong'`,
`'very-strong'` and `'VeryStrong'` all work. Values match the way array keys do, so
`nameOf('3')` finds the case valued `3`.

## Finding cases

```php
DifficultyEnum::fromName('MEDIUM');     // DifficultyEnum::MEDIUM, throws for an unknown name
DifficultyEnum::tryFromName('MEDIUM');  // DifficultyEnum::MEDIUM, null for an unknown name
DifficultyEnum::hasName('MEDIUM');      // true
DifficultyEnum::hasValue(3);            // true, '3' works too
```

`coerce()` turns a case, a value or a case name into a case, which suits request input and
stored data:

```php
DifficultyEnum::coerce(DifficultyEnum::MEDIUM); // DifficultyEnum::MEDIUM
DifficultyEnum::coerce('3');                    // DifficultyEnum::MEDIUM
DifficultyEnum::coerce('MEDIUM');               // DifficultyEnum::MEDIUM
DifficultyEnum::coerce('nonsense');             // null
```

## Comparing cases

Compare with another case or with a raw value:

```php
$difficulty = DifficultyEnum::MEDIUM;

$difficulty->is(DifficultyEnum::MEDIUM);           // true
$difficulty->is(3);                                // true
$difficulty->isNot(DifficultyEnum::EASY);          // true
$difficulty->isIn([DifficultyEnum::EASY, 3]);      // true
$difficulty->isNotIn([1, 2]);                      // true
```

## Random values

```php
DifficultyEnum::randomFirst();   // 4
DifficultyEnum::randomArray(2);  // [1, 3]
DifficultyEnum::random(3);       // Collection([2, 4, 5])
```

The values are distinct and keep declaration order, like Laravel's `Arr::random()`. Asking for
more values than the enum has throws `TooManyRandomValuesException`.

## Calling cases as methods

```php
DifficultyEnum::VERY_EASY();  // 1, the value of the case
DifficultyEnum::NOT_A_CASE(); // throws UndefinedCaseException

$difficulty = DifficultyEnum::MEDIUM;
$difficulty();                // 3
```

A method always wins over this magic call, and PHP method names ignore case. A case named like a
helper (`RANDOM`, `VALUES`, `OPTIONS`, `LABEL`, `IS`...) cannot be called this way, read it with
`DifficultyEnum::RANDOM->value` instead.

## IDE and PHPStan support

`Enum::CASE()` calls go through `__callStatic`, which PhpStorm, PHPStan and Psalm cannot see.
The package can describe them in two ways, pick one.

**A helper file**, leaving your enums untouched:

```bash
php artisan enum:ide-helper                    # scans app/, writes _ide_helper_enums.php
php artisan enum:ide-helper --path=src/Enums   # or any folders
php artisan enum:ide-helper --filename=.ide/enums.php
```

```php
namespace App\Enums {
    /**
     * @method static int VERY_EASY()
     * @method static int EASY()
     */
    enum DifficultyEnum: int {}
}
```

PhpStorm picks the file up on its own. For PHPStan, list it under `stubFiles` in `phpstan.neon`.
Add the file to `.gitignore` and run the command again after changing cases. It starts with an
`exit` guard, so it stops before declaring anything if something ever includes it.

**Tags in the enums themselves**, which every tool reads without setup:

```bash
php artisan enum:annotate                  # scans app/
php artisan enum:annotate --path=src/Enums # or any folders
```

```php
/**
 * @method static int VERY_EASY()
 * @method static int EASY()
 * @method static int MEDIUM()
 */
enum DifficultyEnum: int
```

The command keeps the rest of the docblock, replaces only the tags it wrote before, and warns
about cases a method shadows. Add `--check` to a CI step to fail when a docblock is out of date.

## Picking single traits

`EnumPro` combines every trait. Use the ones you need instead:

| Trait | Methods |
|---|---|
| `EnumNames` | `names()`, `namesToArray()`, `namesToString()`, `nameOf()` |
| `EnumValues` | `values()`, `valuesToArray()`, `valuesToString()`, `valueOf()` |
| `EnumOptions` | `label()`, `options()`, `optionsToArray()`, `selections()`, `selectionsToArray()`, `getOption()`, `getOptions()` |
| `EnumLookups` | `fromName()`, `tryFromName()`, `hasName()`, `hasValue()`, `coerce()` |
| `EnumComparisons` | `is()`, `isNot()`, `isIn()`, `isNotIn()` |
| `EnumRandom` | `random()`, `randomArray()`, `randomFirst()` |
| `EnumStaticCalls` | `Enum::CASE()`, `$case()` |

## Exceptions

Every exception implements `Lazerg\LaravelEnumPro\Exceptions\EnumProException`, so one `catch`
handles them all. None of them is a checked exception.

| Exception | Thrown by | Extends |
|---|---|---|
| `UndefinedCaseException` | `Enum::NOT_A_CASE()` | `BadMethodCallException` |
| `UnknownCaseNameException` | `fromName()` | `ValueError`, like `from()` |
| `TooManyRandomValuesException` | `random()`, `randomArray()`, `randomFirst()` | `InvalidArgumentException` |

## Performance

Each enum's names, values and lookup maps are built on first use and kept for the rest of the
process, so lookups cost the same for 5 cases or 100. On a 25-case enum, PHP 8.5, compared with
13.0.0:

| Method | 13.0.0 | Now |
|---|---|---|
| `namesToArray()` | 0.43 µs | 0.08 µs |
| `nameOf()` | 0.75 µs | 0.12 µs |
| `valueOf()` | 0.96 µs | 0.29 µs |
| `optionsToArray()` | 3.77 µs | 0.24 µs |
| `getOption()` | 3.80 µs | 0.28 µs |
| `selectionsToArray()` | 5.18 µs | 0.26 µs |
| `Enum::CASE()` | 0.85 µs | 0.15 µs |

Every pull request is benchmarked against its base branch on PHP 8.1 to 8.6. See
[benchmarks/README.md](benchmarks/README.md) for the harness and the measurements behind each
design decision.

## AI agents

- **In your app.** The package ships [Laravel Boost](https://github.com/laravel/boost)
  guidelines, so agents in apps that use Boost learn the helpers on `php artisan boost:install`.
- **In this repository.** [AGENTS.md](AGENTS.md) holds the project rules for any coding agent,
  `.claude/skills/` has ready workflows (new helper, bug fix, benchmark, new Laravel version),
  and maintainers can mention `@claude` in issues and pull requests.

## Versioning

The package follows [Semantic Versioning](https://semver.org). Bug fixes ship as patch releases,
new helpers and support for a new PHP or Laravel version as minor releases, and only breaking
changes raise the major version, with notes in [UPGRADING.md](UPGRADING.md). The major version
no longer follows Laravel's, 13.0.0 was the last release numbered that way.

| Package | PHP | Laravel | Gets fixes |
|---|---|---|---|
| 14.x | 8.1 to 8.6 | 9 to 13 | Yes |
| 13.0 | 8.1 to 8.5 | 9 to 13 | No, upgrade to 14.x |
| 0.6 | 8.1 and newer | 6 to 12 | No, the last release for Laravel 6 to 8 |

## Contributing

Bug reports, ideas and pull requests are welcome, see [CONTRIBUTING.md](CONTRIBUTING.md).
Report security problems privately as [SECURITY.md](SECURITY.md) describes. Changes are listed in
[CHANGELOG.md](CHANGELOG.md), and [UPGRADING.md](UPGRADING.md) covers behaviour changes between
versions.

## License

The MIT License. See [LICENSE](LICENSE).
