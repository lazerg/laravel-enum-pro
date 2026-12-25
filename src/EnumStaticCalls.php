<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro;

use Lazerg\LaravelEnumPro\Exceptions\UndefinedCaseException;
use Lazerg\LaravelEnumPro\Support\EnumIndex;

/**
 * Returns case values through calls, Enum::CASE() statically and $case() on an instance.
 *
 * A method of the same name always wins over the magic call, because PHP method names are
 * case-insensitive. A case named RANDOM cannot be called as Enum::RANDOM(), use ->value.
 */
trait EnumStaticCalls
{
    /**
     * Returns the value of this case, or its name in a pure enum.
     *
     * @example (DifficultyEnum::MEDIUM)() // 3
     */
    public function __invoke(): int|string
    {
        // Pure enums have no value property, and ?? reads it without a warning. This one
        // expression measured faster than an instanceof check.
        // @phpstan-ignore property.notFound, return.type
        return $this->value ?? $this->name;
    }

    /**
     * Returns the value of the case named like the called method.
     *
     * @param  array<mixed>  $arguments
     *
     * @throws UndefinedCaseException
     *
     * @example DifficultyEnum::MEDIUM() // 3
     */
    public static function __callStatic(string $name, array $arguments): int|string
    {
        $case = EnumIndex::of(self::class)->casesByName[$name] ?? throw new UndefinedCaseException($name, self::class);

        return EnumIndex::valueOf($case);
    }
}
