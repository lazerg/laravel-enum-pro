<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro;

/**
 * Adds every helper of the package to an enum, backed or pure.
 *
 * Each helper group is also a trait of its own, for enums that need only part of it.
 *
 * @example enum DifficultyEnum: int
 *          {
 *              use \Lazerg\LaravelEnumPro\EnumPro;
 *
 *              case VERY_EASY = 1;
 *              case EASY = 2;
 *              case MEDIUM = 3;
 *          }
 *
 * @see EnumComparisons DifficultyEnum::MEDIUM->is(3) // true
 * @see EnumLookups DifficultyEnum::fromName('MEDIUM') // DifficultyEnum::MEDIUM
 * @see EnumNames DifficultyEnum::namesToArray() // ['VERY_EASY', 'EASY', 'MEDIUM']
 * @see EnumValues DifficultyEnum::valuesToArray() // [1, 2, 3]
 * @see EnumOptions DifficultyEnum::optionsToArray() // [1 => 'Very Easy', 2 => 'Easy', ...]
 * @see EnumRandom DifficultyEnum::randomFirst() // 2
 * @see EnumStaticCalls DifficultyEnum::MEDIUM() // 3
 */
trait EnumPro
{
    use EnumComparisons;
    use EnumLookups;
    use EnumNames;
    use EnumOptions;
    use EnumRandom;
    use EnumStaticCalls;
    use EnumValues;
}
