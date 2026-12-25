<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Lazerg\LaravelEnumPro\EnumPro;

/**
 * Int-backed enum that redefines optionsToArray(), the way 13.0 users customised labels.
 */
enum CustomOptionsEnum: int
{
    use EnumPro;

    case ACTIVE = 1;
    case INACTIVE = 2;

    /** @return array<int|string, string> */
    public static function optionsToArray(): array
    {
        return [1 => 'Enabled', 2 => 'Disabled'];
    }
}
