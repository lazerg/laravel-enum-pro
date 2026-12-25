<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro;

use Lazerg\LaravelEnumPro\Exceptions\UnknownCaseNameException;
use Lazerg\LaravelEnumPro\Support\EnumIndex;

/**
 * Finds cases by name, checks names and values, and turns loose input into a case.
 *
 * Names match exactly, like constants. Values match the way array keys do, so "3" finds 3.
 */
trait EnumLookups
{
    /**
     * Returns the case with the given name, like from() does for a value.
     *
     * @throws UnknownCaseNameException
     *
     * @example DifficultyEnum::fromName('MEDIUM') // DifficultyEnum::MEDIUM
     */
    public static function fromName(string $name): static
    {
        return EnumIndex::of(self::class)->casesByName[$name]
            ?? throw new UnknownCaseNameException($name, self::class);
    }

    /**
     * Returns the case with the given name, or null when no case has it.
     *
     * @example DifficultyEnum::tryFromName('MEDIUM') // DifficultyEnum::MEDIUM
     * @example DifficultyEnum::tryFromName('medium') // null
     */
    public static function tryFromName(string $name): ?static
    {
        return EnumIndex::of(self::class)->casesByName[$name] ?? null;
    }

    /**
     * Tells whether a case has the given name.
     *
     * @example DifficultyEnum::hasName('MEDIUM') // true
     */
    public static function hasName(string $name): bool
    {
        return isset(EnumIndex::of(self::class)->casesByName[$name]);
    }

    /**
     * Tells whether a case has the given value. Pure enums check names.
     *
     * @example DifficultyEnum::hasValue(3) // true
     * @example DifficultyEnum::hasValue('3') // true
     */
    public static function hasValue(int|string $value): bool
    {
        return EnumIndex::of(self::class)->find($value) !== null;
    }

    /**
     * Turns a case, a value or a case name into a case, or returns null when nothing matches.
     *
     * Handy for request input and stored data, where a value may arrive as a string.
     *
     * @example DifficultyEnum::coerce('3') // DifficultyEnum::MEDIUM
     * @example DifficultyEnum::coerce('MEDIUM') // DifficultyEnum::MEDIUM
     * @example DifficultyEnum::coerce(null) // null
     */
    public static function coerce(mixed $value): ?static
    {
        $index = EnumIndex::of(self::class);

        return $index->find($value) ?? (is_string($value) ? $index->casesByName[$value] ?? null : null);
    }
}
