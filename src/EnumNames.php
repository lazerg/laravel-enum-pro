<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro;

use Illuminate\Support\Collection;
use Lazerg\LaravelEnumPro\Support\EnumIndex;

/**
 * Lists case names and finds a case name by its value.
 */
trait EnumNames
{
    /**
     * Returns the case names in declaration order.
     *
     * @return list<string>
     *
     * @example DifficultyEnum::namesToArray() // ['VERY_EASY', 'EASY', 'MEDIUM', ...]
     */
    public static function namesToArray(): array
    {
        return EnumIndex::of(self::class)->names;
    }

    /**
     * Joins the case names into one string.
     *
     * @example DifficultyEnum::namesToString() // 'VERY_EASY, EASY, MEDIUM, STRONG, VERY_STRONG'
     * @example DifficultyEnum::namesToString(' | ') // 'VERY_EASY | EASY | MEDIUM | ...'
     */
    public static function namesToString(string $separator = ', '): string
    {
        return implode($separator, self::namesToArray());
    }

    /**
     * Returns the case names as a Collection.
     *
     * @return Collection<int, string>
     *
     * @example DifficultyEnum::names() // Collection(['VERY_EASY', 'EASY', 'MEDIUM', ...])
     */
    public static function names(): Collection
    {
        return new Collection(self::namesToArray());
    }

    /**
     * Returns the name of the case with the given value, or null when no case has it.
     *
     * A numeric string finds an int value, the way array keys do. Pure enums match by name.
     *
     * @example DifficultyEnum::nameOf(3) // 'MEDIUM'
     * @example DifficultyEnum::nameOf(99) // null
     */
    public static function nameOf(mixed $value): ?string
    {
        return EnumIndex::of(self::class)->find($value)?->name;
    }
}
