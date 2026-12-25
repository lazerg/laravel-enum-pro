<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Lazerg\LaravelEnumPro\EnumPro;

/**
 * String-backed enum with PascalCase case names, the style PER Coding Style recommends.
 */
enum StatusEnum: string
{
    use EnumPro;

    case Active = 'active';
    case OnHold = 'on-hold';
    case HTTPError = 'http-error';
}
