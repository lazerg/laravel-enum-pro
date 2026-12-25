<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Tests\Fixtures\DifficultyEnum;
use Tests\Fixtures\EmptyEnum;
use Tests\Fixtures\SizeEnum;
use Tests\Fixtures\StatusEnum;

it('can get all enum names as a collection', function () {
    expect(DifficultyEnum::names())
        ->toBeInstanceOf(Collection::class)
        ->all()->toBe(['VERY_EASY', 'EASY', 'MEDIUM', 'STRONG', 'VERY_STRONG']);
});

it('can get all enum names as an array', function () {
    expect(DifficultyEnum::namesToArray())->toBe(['VERY_EASY', 'EASY', 'MEDIUM', 'STRONG', 'VERY_STRONG'])
        ->and(StatusEnum::namesToArray())->toBe(['Active', 'OnHold', 'HTTPError'])
        ->and(SizeEnum::namesToArray())->toBe(['SMALL', 'MEDIUM', 'LARGE'])
        ->and(EmptyEnum::namesToArray())->toBe([]);
});

it('can get all enum names as a comma-separated string', function () {
    expect(DifficultyEnum::namesToString())->toBe('VERY_EASY, EASY, MEDIUM, STRONG, VERY_STRONG')
        ->and(SizeEnum::namesToString(' | '))->toBe('SMALL | MEDIUM | LARGE');
});

it('can get enum name by its value', function () {
    expect(DifficultyEnum::nameOf(DifficultyEnum::MEDIUM()))->toBe('MEDIUM')
        ->and(StatusEnum::nameOf('on-hold'))->toBe('OnHold');
});

it('can get enum name by a numeric string value, the way array keys match', function () {
    expect(DifficultyEnum::nameOf('3'))->toBe('MEDIUM');
});

it('can get pure enum name by its name, since names stand in for values', function () {
    expect(SizeEnum::nameOf('LARGE'))->toBe('LARGE')
        ->and(SizeEnum::nameOf('large'))->toBeNull();
});

it('can return null as the name of an unknown value', function () {
    expect(DifficultyEnum::nameOf(99))->toBeNull()
        ->and(DifficultyEnum::nameOf(null))->toBeNull()
        ->and(StatusEnum::nameOf('missing'))->toBeNull();
});
