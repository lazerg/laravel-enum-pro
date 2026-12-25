<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro\Exceptions;

use BadMethodCallException;
use UnitEnum;

/**
 * Thrown by Enum::CASE() when the enum has no case with that name.
 */
class UndefinedCaseException extends BadMethodCallException implements EnumProException
{
    /**
     * @param  class-string<UnitEnum>|null  $enum
     */
    public function __construct(string $name, ?string $enum = null)
    {
        parent::__construct(
            $enum === null
                ? "Case with name {$name} does not exist"
                : "Case with name {$name} does not exist in {$enum}",
        );
    }
}
