<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Lazerg\LaravelEnumPro\Exceptions\EnumProException;
use Lazerg\LaravelEnumPro\Exceptions\TooManyRandomValuesException;
use Tests\Fixtures\DifficultyEnum;
use Tests\Fixtures\EmptyEnum;
use Tests\Fixtures\NarrowedValuesEnum;
use Tests\Fixtures\SizeEnum;

it('can get random enum values as a collection', function () {
    expect(DifficultyEnum::random())
        ->toBeInstanceOf(Collection::class)
        ->toHaveCount(1);
});

it('can get a specific count of random enum values', function () {
    expect(DifficultyEnum::random(3))->toHaveCount(3);
});

it('can get distinct random values that all belong to the enum', function () {
    $values = DifficultyEnum::randomArray(4);

    expect($values)->toHaveCount(4)
        ->and(array_unique($values))->toBe($values)
        ->and(array_diff($values, DifficultyEnum::valuesToArray()))->toBe([]);
});

it('can get every value in declaration order when the count equals the case count', function () {
    expect(DifficultyEnum::randomArray(5))->toBe([1, 2, 3, 4, 5]);
});

it('can get an empty array for a count below one', function () {
    expect(DifficultyEnum::randomArray(0))->toBe([])
        ->and(DifficultyEnum::randomArray(-1))->toBe([]);
});

it('can get a single random enum value', function () {
    expect(DifficultyEnum::randomFirst())->toBeIn([1, 2, 3, 4, 5])
        ->and(SizeEnum::randomFirst())->toBeIn(['SMALL', 'MEDIUM', 'LARGE']);
});

it('can get random enum values as an array', function () {
    expect(DifficultyEnum::randomArray(2))
        ->toBeArray()
        ->toHaveCount(2);
});

it('throws exception when requesting more random values than available', function () {
    DifficultyEnum::random(10);
})->throws(TooManyRandomValuesException::class, 'Cannot get 10 random values, only 5 available');

it('throws exception when picking a random value from an enum without cases', function () {
    EmptyEnum::randomFirst();
})->throws(TooManyRandomValuesException::class, 'Cannot get 1 random values, only 0 available');

it('throws an exception that is an InvalidArgumentException and an EnumProException', function () {
    try {
        DifficultyEnum::randomArray(10);
    } catch (Throwable $exception) {
        expect($exception)
            ->toBeInstanceOf(InvalidArgumentException::class)
            ->toBeInstanceOf(EnumProException::class);

        return;
    }

    $this->fail('No exception was thrown');
});

it('can pick random values only from a valuesToArray() the enum redefines', function () {
    foreach (range(1, 20) as $attempt) {
        expect(NarrowedValuesEnum::randomFirst())->toBe(1)
            ->and(NarrowedValuesEnum::randomArray(1))->toBe([1]);
    }
});

it('throws exception when requesting more random values than a redefined valuesToArray() has', function () {
    NarrowedValuesEnum::random(2);
})->throws(TooManyRandomValuesException::class);
