<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Tests\Fixtures\DifficultyEnum;
use Tests\Fixtures\EmptyEnum;
use Tests\Fixtures\MixedNamesEnum;
use Tests\Fixtures\SizeEnum;
use Tests\Fixtures\StatusEnum;

it('can get all enum values as a collection', function () {
    expect(DifficultyEnum::values())
        ->toBeInstanceOf(Collection::class)
        ->all()->toBe([1, 2, 3, 4, 5]);
});

it('can get all enum values as an array', function () {
    expect(DifficultyEnum::valuesToArray())->toBe([1, 2, 3, 4, 5])
        ->and(StatusEnum::valuesToArray())->toBe(['active', 'on-hold', 'http-error'])
        ->and(EmptyEnum::valuesToArray())->toBe([]);
});

it('can get pure enum names as its values', function () {
    expect(SizeEnum::valuesToArray())->toBe(['SMALL', 'MEDIUM', 'LARGE']);
});

it('can get all enum values as a comma-separated string', function () {
    expect(DifficultyEnum::valuesToString())->toBe('1,2,3,4,5')
        ->and(StatusEnum::valuesToString(' | '))->toBe('active | on-hold | http-error');
});

it('can get enum value by its name with case-insensitive lookup', function () {
    expect(DifficultyEnum::valueOf('VERY_EASY'))->toBe(1)
        ->and(DifficultyEnum::valueOf('medium'))->toBe(3)
        ->and(DifficultyEnum::valueOf('Very strong'))->toBe(5)
        ->and(DifficultyEnum::valueOf('Not found'))->toBeNull();
});

it('can get enum value by its name ignoring spaces, dashes and underscores', function () {
    expect(DifficultyEnum::valueOf('VeryStrong'))->toBe(5)
        ->and(DifficultyEnum::valueOf('very-strong'))->toBe(5)
        ->and(StatusEnum::valueOf('OnHold'))->toBe('on-hold')
        ->and(StatusEnum::valueOf('on hold'))->toBe('on-hold')
        ->and(StatusEnum::valueOf('ON_HOLD'))->toBe('on-hold')
        ->and(StatusEnum::valueOf('http error'))->toBe('http-error');
});

it('can get pure enum value by its name', function () {
    expect(SizeEnum::valueOf('large'))->toBe('LARGE')
        ->and(SizeEnum::valueOf('huge'))->toBeNull();
});

it('can resolve names the way 13.0 did before matching them loosely', function () {
    expect(MixedNamesEnum::valueOf('active'))->toBe('b')
        ->and(MixedNamesEnum::valueOf('Active'))->toBe('b')
        ->and(MixedNamesEnum::valueOf('ab'))->toBe('d')
        ->and(MixedNamesEnum::valueOf('a b'))->toBe('c');
});
