<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro\Support;

use BackedEnum;
use Illuminate\Contracts\Translation\Translator as TranslatorContract;
use Illuminate\Translation\Translator as LaravelTranslator;
use Lazerg\LaravelEnumPro\Attributes\Label;
use ReflectionEnumUnitCase;
use ReflectionMethod;
use ReflectionProperty;
use UnitEnum;

/**
 * Builds the lookup tables of one enum on first use and keeps them for the rest of the process.
 *
 * Cases never change at runtime, so every trait reads these tables instead of walking cases()
 * again. Pure enums use the case name wherever a backed enum uses the value.
 *
 * @internal
 *
 * @template-covariant TEnum of UnitEnum
 */
final class EnumIndex
{
    /** @var array<class-string<UnitEnum>, self<UnitEnum>> */
    private static array $indexes = [];

    /** @var array<string, TEnum>|null */
    private ?array $casesByLooseName = null;

    /** @var array<string, bool> Whether each method still comes from this package. */
    private array $packageMethods = [];

    /** @var array<string, string>|null Label of each case name before translation. */
    private ?array $sourceLabels = null;

    /** The translator the label caches were built with, null outside a Laravel app. */
    private ?TranslatorContract $translator = null;

    /** @var array<string, array<string, string>> Labels by locale, then case name. */
    private array $labels = [];

    /** @var array<string, array<int|string, string>> Value to label maps by locale. */
    private array $options = [];

    /** @var array<string, list<array{value: int|string, display: string}>> */
    private array $selections = [];

    /**
     * @param  class-string<TEnum>  $enum
     * @param  list<string>  $names
     * @param  list<int|string>  $values
     * @param  array<string, TEnum>  $casesByName
     * @param  array<int|string, TEnum>  $casesByValue
     */
    private function __construct(
        public readonly string $enum,
        public readonly array $names,
        public readonly array $values,
        public readonly array $casesByName,
        public readonly array $casesByValue,
    ) {}

    /**
     * Returns the index of the given enum, building it on the first call.
     *
     * @template T of UnitEnum
     *
     * @param  class-string<T>  $enum
     * @return self<T>
     */
    public static function of(string $enum): self
    {
        // The index stored under an enum class is always built from that class.
        /** @var self<T> */
        return self::$indexes[$enum] ??= self::build($enum);
    }

    /**
     * Returns the value of a backed case, or the name of a pure one.
     */
    public static function valueOf(UnitEnum $case): int|string
    {
        return $case instanceof BackedEnum ? $case->value : $case->name;
    }

    /**
     * Finds a case by value, or returns a case of this enum as is.
     *
     * The value is an array key, so "3" finds the case valued 3. Other types find nothing.
     *
     * @return TEnum|null
     */
    public function find(mixed $value): ?UnitEnum
    {
        if (is_int($value) || is_string($value)) {
            return $this->casesByValue[$value] ?? null;
        }

        return $value instanceof $this->enum ? $value : null;
    }

    /**
     * Finds a case by name, trying the 13.0 rule, the exact name, then ignoring case, spaces,
     * dashes and underscores.
     *
     * "very strong", "Very-Strong", "VeryStrong" and "VERY_STRONG" all find VERY_STRONG. The
     * 13.0 rule (upper-case, spaces to underscores) goes first, so old lookups keep their case.
     *
     * @return TEnum|null
     */
    public function findLoose(string $name): ?UnitEnum
    {
        $case = $this->casesByName[strtoupper(str_replace(' ', '_', $name))] ?? $this->casesByName[$name] ?? null;

        if ($case !== null) {
            return $case;
        }

        if ($this->casesByLooseName === null) {
            $this->casesByLooseName = [];

            foreach ($this->casesByName as $caseName => $case) {
                $this->casesByLooseName[self::loosen($caseName)] ??= $case;
            }
        }

        return $this->casesByLooseName[self::loosen($name)] ?? null;
    }

    /**
     * Tells whether the enum still uses this package's version of a method.
     *
     * An enum that defines the method itself may return anything, so results built on it are
     * never cached and methods derived from it call it instead of the cached tables.
     */
    public function isPackageMethod(string $method): bool
    {
        return $this->packageMethods[$method] ??= str_starts_with(
            (string) (new ReflectionMethod($this->enum, $method))->getFileName(),
            dirname(__DIR__).DIRECTORY_SEPARATOR,
        );
    }

    /**
     * Returns the values random picks come from.
     *
     * An enum that redefines valuesToArray() changes the pool, as it did in 13.0. Otherwise the
     * cached values serve, and an enum using EnumRandom without EnumValues works too.
     *
     * @return array<int|string>
     */
    public function pool(): array
    {
        if (method_exists($this->enum, 'valuesToArray') && ! $this->isPackageMethod('valuesToArray')) {
            $values = $this->enum::valuesToArray();

            return is_array($values) ? array_filter($values, fn ($value) => is_int($value) || is_string($value)) : [];
        }

        return $this->values;
    }

    /**
     * Returns the default label of a case in the given or current locale.
     *
     * It is the translation of enums.{Enum}.{CASE} when the app has one, otherwise the
     * #[Label] text or a headline of the name, passed through the translator for JSON files.
     */
    public function label(UnitEnum $case, ?string $locale = null): string
    {
        $locale = $this->locale($locale);

        return ($this->labels[$locale] ??= $this->translate($locale))[$case->name];
    }

    /**
     * Returns the value to default label map in the given or current locale.
     *
     * @return array<int|string, string>
     */
    public function options(?string $locale = null): array
    {
        $locale = $this->locale($locale);

        return $this->options[$locale] ??= self::combine(
            $this->values,
            $this->labels[$locale] ??= $this->translate($locale),
        );
    }

    /**
     * Returns the value and display pairs of the default labels in the given or current locale.
     *
     * @return list<array{value: int|string, display: string}>
     */
    public function selections(?string $locale = null): array
    {
        return $this->selections[$this->locale($locale)] ??= self::pairs($this->options($locale));
    }

    /**
     * Turns a value to label map into value and display pairs.
     *
     * @param  array<int|string, string>  $options
     * @return list<array{value: int|string, display: string}>
     */
    public static function pairs(array $options): array
    {
        $pairs = [];

        foreach ($options as $value => $label) {
            $pairs[] = ['value' => $value, 'display' => $label];
        }

        return $pairs;
    }

    /**
     * Turns a case name into words, keeping acronyms in mixed-case names.
     *
     * VERY_EASY, VeryEasy and very_easy all become "Very Easy", HTTPError becomes "HTTP Error".
     */
    public static function headline(string $name): string
    {
        // All-caps names keep the 13.0 formula, so B2B stays "B2b" rather than "B2 B".
        if (strtoupper($name) === $name) {
            return ucwords(strtolower(str_replace('_', ' ', $name)));
        }

        // Splits on separators, before an inner capital and before the last capital of an acronym.
        $words = preg_split('/[\s_\-]+|(?<=[a-z0-9])(?=[A-Z])|(?<=[A-Z])(?=[A-Z][a-z])/', $name, -1, PREG_SPLIT_NO_EMPTY)
            ?: [$name];

        return implode(' ', array_map(ucfirst(...), $words));
    }

    /**
     * @template T of UnitEnum
     *
     * @param  class-string<T>  $enum
     * @return self<T>
     */
    private static function build(string $enum): self
    {
        $names = $values = $casesByName = $casesByValue = [];

        foreach ($enum::cases() as $case) {
            $value = self::valueOf($case);

            $names[] = $case->name;
            $values[] = $value;
            $casesByName[$case->name] = $case;
            $casesByValue[$value] = $case;
        }

        return new self($enum, $names, $values, $casesByName, $casesByValue);
    }

    /**
     * Returns the locale the labels are cached under, an empty string outside a Laravel app.
     *
     * A new translator instance (a fresh app in tests, another Octane worker state) drops
     * the caches built with the old one.
     */
    private function locale(?string $locale): string
    {
        $translator = Translator::current();

        if ($translator !== $this->translator) {
            $this->translator = $translator;
            $this->labels = $this->options = $this->selections = [];
        }

        return $translator === null ? '' : ($locale ?? $translator->getLocale());
    }

    /**
     * Builds the labels of every case for one locale.
     *
     * @return array<string, string>
     */
    private function translate(string $locale): array
    {
        $labels = $this->sourceLabels();

        if ($this->translator === null) {
            return $labels;
        }

        return $this->quietly(function () use ($labels, $locale): array {
            foreach ($labels as $name => $label) {
                $key = "enums.{$this->enum}.{$name}";

                // The current locale's files win over the fallback locale's enums.php entry.
                $labels[$name] = $this->line($key, $locale, false)
                    ?? $this->line($label, $locale, false)
                    ?? $this->line($key, $locale, true)
                    ?? $label;
            }

            return $labels;
        });
    }

    /**
     * Runs label lookups with the app's missing translation handler switched off.
     *
     * A case without a translation is normal here, not a missing key. Laravel 10 and early 11
     * fire the handler even inside has(), so this flips the flag that newer has() flips itself.
     *
     * @param  callable(): array<string, string>  $lookups
     * @return array<string, string>
     */
    private function quietly(callable $lookups): array
    {
        if (! $this->translator instanceof LaravelTranslator
            || ! property_exists($this->translator, 'handleMissingTranslationKeys')) {
            return $lookups();
        }

        $flag = new ReflectionProperty($this->translator, 'handleMissingTranslationKeys');
        $handles = $flag->getValue($this->translator);
        $flag->setValue($this->translator, false);

        try {
            return $lookups();
        } finally {
            $flag->setValue($this->translator, $handles);
        }
    }

    /**
     * Returns the translation of a key, or null when there is none.
     */
    private function line(string $key, string $locale, bool $fallback): ?string
    {
        if ($this->translator instanceof LaravelTranslator) {
            if (! $this->translator->has($key, $locale, $fallback)) {
                return null;
            }

            $line = $this->translator->get($key, [], $locale, $fallback);
        } else {
            $line = $this->translator?->get($key, [], $locale);
        }

        return is_string($line) && $line !== $key ? $line : null;
    }

    /**
     * Reads #[Label] once per enum, falling back to a headline of the case name.
     *
     * @return array<string, string>
     */
    private function sourceLabels(): array
    {
        if ($this->sourceLabels === null) {
            $this->sourceLabels = [];

            foreach ($this->names as $name) {
                $attribute = (new ReflectionEnumUnitCase($this->enum, $name))->getAttributes(Label::class)[0] ?? null;

                $this->sourceLabels[$name] = $attribute?->newInstance()->text ?? self::headline($name);
            }
        }

        return $this->sourceLabels;
    }

    /**
     * Pairs each value with the label at the same position, both in declaration order.
     *
     * @param  list<int|string>  $values
     * @param  array<string, string>  $labels
     * @return array<int|string, string>
     */
    private static function combine(array $values, array $labels): array
    {
        return $values === [] ? [] : array_combine($values, array_values($labels));
    }

    private static function loosen(string $name): string
    {
        return strtolower(str_replace([' ', '-', '_'], '', $name));
    }
}
