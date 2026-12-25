<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Lazerg\LaravelEnumPro\EnumPro;

/**
 * Pure enum, where case names stand in for the values it does not have.
 */
enum SizeEnum
{
    use EnumPro;

    case SMALL;
    case MEDIUM;
    case LARGE;
}
