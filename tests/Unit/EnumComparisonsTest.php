<?php

declare(strict_types=1);

use Tests\Fixtures\DifficultyEnum;
use Tests\Fixtures\SizeEnum;
use Tests\Fixtures\StatusEnum;

it('can tell whether a case is the given case or value', function () {
    expect(DifficultyEnum::MEDIUM->is(DifficultyEnum::MEDIUM))->toBeTrue()
        ->and(DifficultyEnum::MEDIUM->is(3))->toBeTrue()
        ->and(DifficultyEnum::MEDIUM->is('3'))->toBeTrue()
        ->and(DifficultyEnum::MEDIUM->is(DifficultyEnum::EASY))->toBeFalse()
        ->and(DifficultyEnum::MEDIUM->is(2))->toBeFalse()
        ->and(DifficultyEnum::MEDIUM->is(null))->toBeFalse()
        ->and(StatusEnum::OnHold->is('on-hold'))->toBeTrue()
        ->and(SizeEnum::SMALL->is('SMALL'))->toBeTrue();
});

it('can tell that a case is not a case of another enum or its name', function () {
    expect(DifficultyEnum::MEDIUM->is('MEDIUM'))->toBeFalse()
        ->and(StatusEnum::Active->is(SizeEnum::SMALL))->toBeFalse();
});

it('can tell whether a case is not the given case or value', function () {
    expect(DifficultyEnum::MEDIUM->isNot(DifficultyEnum::EASY))->toBeTrue()
        ->and(DifficultyEnum::MEDIUM->isNot(3))->toBeFalse();
});

it('can tell whether a case is in a list of cases and values', function () {
    expect(DifficultyEnum::MEDIUM->isIn([DifficultyEnum::EASY, 3]))->toBeTrue()
        ->and(DifficultyEnum::MEDIUM->isIn([1, 2]))->toBeFalse()
        ->and(DifficultyEnum::MEDIUM->isIn([]))->toBeFalse()
        ->and(DifficultyEnum::MEDIUM->isIn(collect([DifficultyEnum::MEDIUM])))->toBeTrue();
});

it('can tell whether a case is not in a list of cases and values', function () {
    expect(DifficultyEnum::MEDIUM->isNotIn([DifficultyEnum::EASY, 5]))->toBeTrue()
        ->and(DifficultyEnum::MEDIUM->isNotIn([3]))->toBeFalse();
});
