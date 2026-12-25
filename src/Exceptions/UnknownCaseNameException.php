<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro\Exceptions;

use UnitEnum;
use ValueError;

/**
 * Thrown by fromName() for a name that no case has, the way from() throws for a value.
 */
class UnknownCaseNameException extends ValueError implements EnumProException
{
    /**
     * @param  class-string<UnitEnum>  $enum
     */
    public function __construct(string $name, string $enum)
    {
        parent::__construct("\"{$name}\" is not a valid case name for enum {$enum}");
    }
}
