<?php

declare(strict_types=1);

/**
 * Declares an int-backed enum that uses only the given trait, and returns its class name.
 */
function enumWithOnly(string $trait): string
{
    $class = 'Tests\\Single\\'.$trait.'Enum';

    if (! enum_exists($class)) {
        eval("namespace Tests\\Single; enum {$trait}Enum: int { use \\Lazerg\\LaravelEnumPro\\{$trait}; case ONE = 1; case TWO = 2; }");
    }

    return $class;
}

it('can use each trait on its own, without the others', function () {
    $names = enumWithOnly('EnumNames');
    $values = enumWithOnly('EnumValues');
    $options = enumWithOnly('EnumOptions');
    $lookups = enumWithOnly('EnumLookups');
    $comparisons = enumWithOnly('EnumComparisons');
    $random = enumWithOnly('EnumRandom');
    $calls = enumWithOnly('EnumStaticCalls');

    expect($names::namesToArray())->toBe(['ONE', 'TWO'])
        ->and($values::valueOf('two'))->toBe(2)
        ->and($options::optionsToArray())->toBe([1 => 'One', 2 => 'Two'])
        ->and($lookups::coerce('2')?->name)->toBe('TWO')
        ->and($comparisons::from(1)->isIn([1]))->toBeTrue()
        ->and($random::randomArray(2))->toBe([1, 2])
        ->and($calls::TWO())->toBe(2);
});
