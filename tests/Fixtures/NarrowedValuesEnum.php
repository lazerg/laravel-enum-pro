<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Lazerg\LaravelEnumPro\EnumPro;

/**
 * Int-backed enum that redefines valuesToArray() to hide a case from random picks.
 */
enum NarrowedValuesEnum: int
{
    use EnumPro;

    case SHOWN = 1;
    case HIDDEN = 2;

    /** @return list<int> */
    public static function valuesToArray(): array
    {
        return [1];
    }
}
