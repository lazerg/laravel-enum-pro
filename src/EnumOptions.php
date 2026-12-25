<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro;

use Illuminate\Support\Collection;
use Lazerg\LaravelEnumPro\Support\EnumIndex;

/**
 * Builds value and label pairs for selects, radio groups and API resources.
 *
 * Labels come from label(), so an enum that defines its own label() changes them everywhere.
 * Otherwise they are cached per enum and locale.
 */
trait EnumOptions
{
    /**
     * Returns the label of this case, in the given locale or the app's current one.
     *
     * The label is the enums.{Enum}.{CASE} translation when the app has one, otherwise the
     * #[Label] text or a headline of the name. Define label() in the enum to replace all that.
     *
     * @example DifficultyEnum::VERY_EASY->label() // 'Very Easy'
     * @example DifficultyEnum::VERY_EASY->label('uz') // 'Juda oson', from lang/uz/enums.php
     */
    public function label(?string $locale = null): string
    {
        return EnumIndex::of(self::class)->label($this, $locale);
    }

    /**
     * Returns every case as a value to label map.
     *
     * @return array<int|string, string>
     *
     * @example DifficultyEnum::optionsToArray() // [1 => 'Very Easy', 2 => 'Easy', ...]
     */
    public static function optionsToArray(): array
    {
        $index = EnumIndex::of(self::class);

        if ($index->isPackageMethod('label')) {
            return $index->options();
        }

        $options = [];

        foreach (self::cases() as $case) {
            $options[EnumIndex::valueOf($case)] = $case->label();
        }

        return $options;
    }

    /**
     * Returns every case as a value and display pair, ready for a select input.
     *
     * @return list<array{value: int|string, display: string}>
     *
     * @example DifficultyEnum::selectionsToArray()
     *          // [['value' => 1, 'display' => 'Very Easy'], ...]
     */
    public static function selectionsToArray(): array
    {
        $index = EnumIndex::of(self::class);

        return $index->isPackageMethod('optionsToArray') && $index->isPackageMethod('label')
            ? $index->selections()
            : EnumIndex::pairs(self::optionsToArray());
    }

    /**
     * Returns every case as a value to label map in a Collection.
     *
     * @return Collection<int|string, string>
     *
     * @example DifficultyEnum::options() // Collection([1 => 'Very Easy', 2 => 'Easy', ...])
     */
    public static function options(): Collection
    {
        return new Collection(self::optionsToArray());
    }

    /**
     * Returns every case as a value and display pair in a Collection.
     *
     * @return Collection<int, array{value: int|string, display: string}>
     *
     * @example DifficultyEnum::selections()
     *          // Collection([['value' => 1, 'display' => 'Very Easy'], ...])
     */
    public static function selections(): Collection
    {
        return new Collection(self::selectionsToArray());
    }

    /**
     * Returns the label of the case with the given value, or null when no case has it.
     *
     * It reads optionsToArray(), so an enum that redefines that method changes this too.
     *
     * @example DifficultyEnum::getOption(5) // 'Very Strong'
     * @example DifficultyEnum::getOption(99) // null
     */
    public static function getOption(mixed $value): ?string
    {
        if ($value instanceof self) {
            $value = EnumIndex::valueOf($value);
        }

        return is_int($value) || is_string($value) ? self::optionsToArray()[$value] ?? null : null;
    }

    /**
     * Returns the labels of the given values in declaration order, skipping unknown values.
     *
     * @param  array<int|string>  $values
     * @return list<string>
     *
     * @example DifficultyEnum::getOptions([5, 3]) // ['Medium', 'Very Strong']
     */
    public static function getOptions(array $values): array
    {
        return array_values(array_intersect_key(self::optionsToArray(), array_flip($values)));
    }
}
