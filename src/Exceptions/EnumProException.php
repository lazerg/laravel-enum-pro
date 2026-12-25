<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro\Exceptions;

use Throwable;

/**
 * Marks every exception this package throws, so one catch block can handle them all.
 */
interface EnumProException extends Throwable {}
