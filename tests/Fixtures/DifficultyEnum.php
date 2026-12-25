<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Lazerg\LaravelEnumPro\EnumPro;

/**
 * Int-backed enum with SCREAMING_SNAKE case names, the style the package started with.
 */
enum DifficultyEnum: int
{
    use EnumPro;

    case VERY_EASY = 1;
    case EASY = 2;
    case MEDIUM = 3;
    case STRONG = 4;
    case VERY_STRONG = 5;

    /** A constant, not a case, so DifficultyEnum::DEFAULT() must not resolve. */
    public const DEFAULT = self::MEDIUM;
}
