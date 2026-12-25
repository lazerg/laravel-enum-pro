<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro;

use Illuminate\Support\Collection;
use Lazerg\LaravelEnumPro\Support\EnumIndex;

/**
 * Lists case values and finds a case value by its name.
 *
 * Pure enums have no values, so their case names stand in for them.
 */
trait EnumValues
{
    /**
     * Returns the case values in declaration order.
     *
     * @return list<int|string>
     *
     * @example DifficultyEnum::valuesToArray() // [1, 2, 3, 4, 5]
     */
    public static function valuesToArray(): array
    {
        return EnumIndex::of(self::class)->values;
    }

    /**
     * Joins the case values into one string.
     *
     * @example DifficultyEnum::valuesToString() // '1,2,3,4,5'
     * @example DifficultyEnum::valuesToString(' | ') // '1 | 2 | 3 | 4 | 5'
     */
    public static function valuesToString(string $separator = ','): string
    {
        return implode($separator, self::valuesToArray());
    }

    /**
     * Returns the case values as a Collection.
     *
     * @return Collection<int, int|string>
     *
     * @example DifficultyEnum::values() // Collection([1, 2, 3, 4, 5])
     */
    public static function values(): Collection
    {
        return new Collection(self::valuesToArray());
    }

    /**
     * Returns the value of the case with the given name, or null when no case has it.
     *
     * The name is matched ignoring case, spaces, dashes and underscores, so a label or a
     * slug works too.
     *
     * @example DifficultyEnum::valueOf('VERY_STRONG') // 5
     * @example DifficultyEnum::valueOf('very strong') // 5
     * @example DifficultyEnum::valueOf('invalid') // null
     */
    public static function valueOf(string $name): int|string|null
    {
        $case = EnumIndex::of(self::class)->findLoose($name);

        return $case === null ? null : EnumIndex::valueOf($case);
    }
}
