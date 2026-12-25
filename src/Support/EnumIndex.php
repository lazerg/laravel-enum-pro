<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro\Support;

use BackedEnum;
use ReflectionMethod;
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

    /** @var array<string, string>|null Label of each case name. */
    private ?array $labels = null;

    /** @var array<int|string, string>|null */
    private ?array $options = null;

    /** @var list<array{value: int|string, display: string}>|null */
    private ?array $selections = null;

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
     * Returns the default label of a case, a headline made from its name.
     */
    public function label(UnitEnum $case): string
    {
        return $this->labels()[$case->name];
    }

    /**
     * Returns the value to default label map, built once.
     *
     * @return array<int|string, string>
     */
    public function options(): array
    {
        return $this->options ??= self::combine($this->values, $this->labels());
    }

    /**
     * Returns the value and display pairs of the default labels, built once.
     *
     * @return list<array{value: int|string, display: string}>
     */
    public function selections(): array
    {
        return $this->selections ??= self::pairs($this->options());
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
     * Builds a headline label for every case name, once.
     *
     * @return array<string, string>
     */
    private function labels(): array
    {
        if ($this->labels === null) {
            $this->labels = [];

            foreach ($this->names as $name) {
                $this->labels[$name] = self::headline($name);
            }
        }

        return $this->labels;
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
