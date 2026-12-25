## Laravel Enum Pro

`lazerg/laravel-enum-pro` adds labels, translations, lookups, comparisons, select options and
`Enum::CASE()` value calls to native enums through the `\Lazerg\LaravelEnumPro\EnumPro` trait.
It works for int-backed, string-backed and pure enums. Pure enums use case names as values.

### Conventions

- Use the package helpers instead of loops over `cases()` or `collect(Enum::cases())`. They read
  tables cached per enum, so they are fast in loops.
- Labels come from `$case->label()`. Change one with `#[\Lazerg\LaravelEnumPro\Attributes\Label('Text')]`
  on the case, translate them in `lang/{locale}/enums.php` keyed by enum class and then case
  name, or define `label()` in the enum to take over completely.
- Selects get `Enum::optionsToArray()` (value to label) or `Enum::selectionsToArray()` (a list of
  `['value' => ..., 'display' => ...]`). `Enum::getOption($value)` returns one label.
- Turn request or database input into a case with `Enum::coerce($input)`, which accepts a case,
  a value (also as a numeric string) or a case name and returns null when nothing matches.
- Find by name with `Enum::fromName('Name')` (throws) or `Enum::tryFromName('Name')` (null).
  Check with `Enum::hasName()` and `Enum::hasValue()`.
- Compare with `$case->is($caseOrValue)`, `isNot()`, `isIn([...])` and `isNotIn([...])`.
- `Enum::CASE()` returns the case value. After adding or renaming cases, run
  `php artisan enum:annotate` (tags in the enums) or `php artisan enum:ide-helper` (a separate
  `_ide_helper_enums.php`), whichever the project uses, so the IDE and PHPStan know these calls.
- A case named like a helper method (`RANDOM`, `VALUES`, `NAMES`, `OPTIONS`, `LABEL`, `IS`)
  cannot be called as `Enum::CASE()`. Use `Enum::CASE->value` for it.

@verbatim
<code-snippet name="An enum with labels, options and lookups" lang="php">
use Lazerg\LaravelEnumPro\Attributes\Label;
use Lazerg\LaravelEnumPro\EnumPro;

enum OrderStatus: string
{
    use EnumPro;

    case Pending = 'pending';

    #[Label('On its way')]
    case Shipped = 'shipped';
}

OrderStatus::optionsToArray();                    // ['pending' => 'Pending', 'shipped' => 'On its way']
OrderStatus::coerce($request->input('status'));   // OrderStatus::Shipped for 'shipped', null for junk
$order->status->isIn([OrderStatus::Pending, 'shipped']);
OrderStatus::Shipped();                           // 'shipped'
</code-snippet>
@endverbatim
