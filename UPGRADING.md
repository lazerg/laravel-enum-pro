# Upgrading

## From 13.0 to 14.0

Every public method keeps its name, signature and return type. These behaviours changed.

### New methods can shadow `Enum::CASE()` calls

Enums using `EnumPro` gain `label()`, `is()`, `isNot()`, `isIn()`, `isNotIn()`, `fromName()`,
`tryFromName()`, `hasName()`, `hasValue()` and `coerce()`. PHP method names ignore case and a
method always wins over `__callStatic`, so a case named like one of them (`LABEL`, `IS`, `ISIN`,
`COERCE`...) can no longer be read as `Enum::LABEL()`. Read it as `Enum::LABEL->value`.

`php artisan enum:annotate` lists every such case in your app.

### Your own `label()` now drives the options

If an enum already defines a `label()` method, `options()`, `optionsToArray()`, `selections()`,
`selectionsToArray()`, `getOption()` and `getOptions()` now use it instead of the label built
from the case name. It must be an instance method callable without arguments.

### Labels for other naming styles

Labels for SCREAMING_SNAKE names (`VERY_EASY` gives "Very Easy") are unchanged. Other styles now
read naturally: `VeryEasy` gives "Very Easy" instead of "Veryeasy", and `HTTPError` gives
"HTTP Error".

### Labels pass through the translator

In a Laravel app, labels are looked up as `enums.{Enum}.{CASE}` translations and then passed
through the translator, so a JSON translation file with a key like `"Active"` now translates the
label of a case named `Active`. The lookups never fire the app's missing translation handler.

### Lookups

- `valueOf()` also matches PascalCase names, dashes and missing separators (`'VeryStrong'`,
  `'very-strong'`). It tries the 13.0 rule first, so every name that matched before still finds
  the same case.
- `nameOf()` and `getOption()` accept a case of the same enum. They return `null` for values that
  are neither an int nor a string, where `true` or `3.0` used to be cast like an array key.
- `randomArray(0)` and negative counts return `[]` instead of throwing a `ValueError`.

### Exceptions

`UndefinedCaseException` extends `BadMethodCallException` instead of `Exception` (so it is still
an `Exception`), and its message names the enum: "Case with name FOO does not exist in
App\Enums\Status". Code that compares the old message exactly needs updating.

### Service provider

Laravel now discovers `Lazerg\LaravelEnumPro\EnumProServiceProvider`, which only registers the
`enum:annotate` and `enum:ide-helper` commands when running in the console.
