<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Lazerg\LaravelEnumPro\EnumPro;

/**
 * Enum without cases, which PHP allows, to check the edge of every list method.
 */
enum EmptyEnum: int
{
    use EnumPro;
}
