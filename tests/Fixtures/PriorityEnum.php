<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Lazerg\LaravelEnumPro\EnumPro;

/**
 * Int-backed enum that defines its own label(), which must win over the package default.
 */
enum PriorityEnum: int
{
    use EnumPro;

    case LOW = 1;
    case HIGH = 2;

    public function label(): string
    {
        return match ($this) {
            self::LOW => 'Can wait',
            self::HIGH => 'Urgent',
        };
    }
}
