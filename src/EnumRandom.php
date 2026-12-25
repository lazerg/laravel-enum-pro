<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro;

use Illuminate\Support\Collection;
use Lazerg\LaravelEnumPro\Exceptions\TooManyRandomValuesException;
use Lazerg\LaravelEnumPro\Support\EnumIndex;

/**
 * Picks random case values, for factories, seeders and tests.
 *
 * It picks from valuesToArray() when the enum has it, so an enum that redefines that method
 * changes the pool, and from the cached values otherwise.
 */
trait EnumRandom
{
    /**
     * Returns the given number of distinct random values, in declaration order like Laravel's
     * Arr::random(). A count below one returns an empty array.
     *
     * @return list<int|string>
     *
     * @throws TooManyRandomValuesException
     *
     * @example DifficultyEnum::randomArray(2) // [1, 3]
     */
    public static function randomArray(int $count = 1): array
    {
        $values = EnumIndex::of(self::class)->pool();

        if ($count > count($values)) {
            throw new TooManyRandomValuesException($count, count($values));
        }

        if ($count < 1) {
            return [];
        }

        $picked = [];

        foreach ((array) array_rand($values, $count) as $key) {
            $picked[] = $values[$key];
        }

        return $picked;
    }

    /**
     * Returns one random value.
     *
     * @throws TooManyRandomValuesException
     *
     * @example DifficultyEnum::randomFirst() // 4
     */
    public static function randomFirst(): int|string
    {
        $values = EnumIndex::of(self::class)->pool();

        if ($values === []) {
            throw new TooManyRandomValuesException(1, 0);
        }

        return $values[array_rand($values)];
    }

    /**
     * Returns the given number of distinct random values as a Collection.
     *
     * @return Collection<int, int|string>
     *
     * @throws TooManyRandomValuesException
     *
     * @example DifficultyEnum::random(3) // Collection([1, 2, 5])
     */
    public static function random(int $count = 1): Collection
    {
        return new Collection(self::randomArray($count));
    }
}
