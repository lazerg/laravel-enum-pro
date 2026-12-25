<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro;

use Lazerg\LaravelEnumPro\Support\EnumIndex;

/**
 * Compares a case with other cases or with raw values, as stored in a database or a request.
 *
 * Values match the way array keys do, so "3" equals the case valued 3. Pure enums compare names.
 */
trait EnumComparisons
{
    /**
     * Tells whether this case is the given case, or the case with the given value.
     *
     * @example DifficultyEnum::MEDIUM->is(DifficultyEnum::MEDIUM) // true
     * @example DifficultyEnum::MEDIUM->is(3) // true
     */
    public function is(mixed $other): bool
    {
        return EnumIndex::of(self::class)->find($other) === $this;
    }

    /**
     * Tells whether this case is neither the given case nor the case with the given value.
     *
     * @example DifficultyEnum::MEDIUM->isNot(DifficultyEnum::EASY) // true
     */
    public function isNot(mixed $other): bool
    {
        return EnumIndex::of(self::class)->find($other) !== $this;
    }

    /**
     * Tells whether this case is any of the given cases or values.
     *
     * @param  iterable<mixed>  $others
     *
     * @example DifficultyEnum::MEDIUM->isIn([DifficultyEnum::EASY, 3]) // true
     */
    public function isIn(iterable $others): bool
    {
        $index = EnumIndex::of(self::class);

        foreach ($others as $other) {
            if ($index->find($other) === $this) {
                return true;
            }
        }

        return false;
    }

    /**
     * Tells whether this case is none of the given cases or values.
     *
     * @param  iterable<mixed>  $others
     *
     * @example DifficultyEnum::MEDIUM->isNotIn([DifficultyEnum::EASY, 5]) // true
     */
    public function isNotIn(iterable $others): bool
    {
        return ! $this->isIn($others);
    }
}
