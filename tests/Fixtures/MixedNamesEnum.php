<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Lazerg\LaravelEnumPro\EnumPro;

/**
 * String-backed enum whose names differ only by letter case or separators.
 */
enum MixedNamesEnum: string
{
    use EnumPro;

    case Active = 'a';
    case ACTIVE = 'b';
    case A_B = 'c';
    case AB = 'd';
}
