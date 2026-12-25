<?php

declare(strict_types=1);

use Lazerg\LaravelEnumPro\Exceptions\EnumProException;
use Lazerg\LaravelEnumPro\Exceptions\UndefinedCaseException;
use Tests\Fixtures\DifficultyEnum;
use Tests\Fixtures\SizeEnum;
use Tests\Fixtures\StatusEnum;

it('can get enum value using static method call with case name', function () {
    expect(DifficultyEnum::VERY_EASY())->toBe(1)
        ->and(DifficultyEnum::MEDIUM())->toBe(3)
        ->and(DifficultyEnum::VERY_STRONG())->toBe(5)
        ->and(StatusEnum::OnHold())->toBe('on-hold')
        ->and(SizeEnum::LARGE())->toBe('LARGE');
});

it('throws exception when calling non-existent case as static method', function () {
    DifficultyEnum::NON_EXISTENT();
})->throws(
    UndefinedCaseException::class,
    'Case with name NON_EXISTENT does not exist in Tests\Fixtures\DifficultyEnum',
);

it('throws exception when calling a constant that is not a case as static method', function () {
    DifficultyEnum::DEFAULT();
})->throws(UndefinedCaseException::class);

it('throws an exception that is a BadMethodCallException and an EnumProException', function () {
    try {
        DifficultyEnum::NON_EXISTENT();
    } catch (Throwable $exception) {
        expect($exception)
            ->toBeInstanceOf(BadMethodCallException::class)
            ->toBeInstanceOf(EnumProException::class);

        return;
    }

    $this->fail('No exception was thrown');
});

it('can get enum value by invoking the enum instance', function () {
    $enum = DifficultyEnum::MEDIUM;

    expect($enum())->toBe(3)
        ->and((StatusEnum::Active)())->toBe('active')
        ->and((SizeEnum::SMALL)())->toBe('SMALL');
});
