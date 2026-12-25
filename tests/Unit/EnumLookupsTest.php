<?php

declare(strict_types=1);

use Lazerg\LaravelEnumPro\Exceptions\EnumProException;
use Lazerg\LaravelEnumPro\Exceptions\UnknownCaseNameException;
use Tests\Fixtures\DifficultyEnum;
use Tests\Fixtures\SizeEnum;
use Tests\Fixtures\StatusEnum;

it('can get a case by its exact name', function () {
    expect(DifficultyEnum::fromName('MEDIUM'))->toBe(DifficultyEnum::MEDIUM)
        ->and(StatusEnum::fromName('OnHold'))->toBe(StatusEnum::OnHold)
        ->and(SizeEnum::fromName('LARGE'))->toBe(SizeEnum::LARGE);
});

it('throws exception when getting a case by a name no case has', function () {
    DifficultyEnum::fromName('medium');
})->throws(UnknownCaseNameException::class, '"medium" is not a valid case name for enum Tests\Fixtures\DifficultyEnum');

it('throws a ValueError like from() does, that is also an EnumProException', function () {
    try {
        DifficultyEnum::fromName('DEFAULT');
    } catch (Throwable $exception) {
        expect($exception)
            ->toBeInstanceOf(ValueError::class)
            ->toBeInstanceOf(EnumProException::class);

        return;
    }

    $this->fail('No exception was thrown');
});

it('can try to get a case by its name and get null for unknown names and constants', function () {
    expect(DifficultyEnum::tryFromName('MEDIUM'))->toBe(DifficultyEnum::MEDIUM)
        ->and(DifficultyEnum::tryFromName('medium'))->toBeNull()
        ->and(DifficultyEnum::tryFromName('DEFAULT'))->toBeNull();
});

it('can tell whether a case has the given name', function () {
    expect(DifficultyEnum::hasName('MEDIUM'))->toBeTrue()
        ->and(DifficultyEnum::hasName('Medium'))->toBeFalse()
        ->and(DifficultyEnum::hasName('DEFAULT'))->toBeFalse();
});

it('can tell whether a case has the given value', function () {
    expect(DifficultyEnum::hasValue(3))->toBeTrue()
        ->and(DifficultyEnum::hasValue('3'))->toBeTrue()
        ->and(DifficultyEnum::hasValue(99))->toBeFalse()
        ->and(StatusEnum::hasValue('on-hold'))->toBeTrue()
        ->and(StatusEnum::hasValue('OnHold'))->toBeFalse()
        ->and(SizeEnum::hasValue('SMALL'))->toBeTrue();
});

it('can coerce a case, a value or a name into a case', function () {
    expect(DifficultyEnum::coerce(DifficultyEnum::MEDIUM))->toBe(DifficultyEnum::MEDIUM)
        ->and(DifficultyEnum::coerce(3))->toBe(DifficultyEnum::MEDIUM)
        ->and(DifficultyEnum::coerce('3'))->toBe(DifficultyEnum::MEDIUM)
        ->and(DifficultyEnum::coerce('MEDIUM'))->toBe(DifficultyEnum::MEDIUM)
        ->and(StatusEnum::coerce('on-hold'))->toBe(StatusEnum::OnHold)
        ->and(StatusEnum::coerce('OnHold'))->toBe(StatusEnum::OnHold)
        ->and(SizeEnum::coerce('SMALL'))->toBe(SizeEnum::SMALL);
});

it('can coerce anything that matches nothing into null', function () {
    expect(DifficultyEnum::coerce(null))->toBeNull()
        ->and(DifficultyEnum::coerce(99))->toBeNull()
        ->and(DifficultyEnum::coerce('medium'))->toBeNull()
        ->and(DifficultyEnum::coerce(StatusEnum::Active))->toBeNull()
        ->and(DifficultyEnum::coerce([3]))->toBeNull();
});
