<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Lazerg\LaravelEnumPro\Attributes\Label;
use Lazerg\LaravelEnumPro\EnumPro;

/**
 * Int-backed enum with a #[Label] on one case, so the other keeps its headline label.
 */
enum LabeledEnum: int
{
    use EnumPro;

    #[Label('Hard to say')]
    case UNKNOWN = 0;

    case KNOWN = 1;
}
