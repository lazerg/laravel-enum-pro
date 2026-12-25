<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro\Exceptions;

use InvalidArgumentException;

/**
 * Thrown when more distinct random values are requested than the enum has cases.
 */
class TooManyRandomValuesException extends InvalidArgumentException implements EnumProException
{
    public function __construct(int $requested, int $available)
    {
        parent::__construct("Cannot get {$requested} random values, only {$available} available");
    }
}
