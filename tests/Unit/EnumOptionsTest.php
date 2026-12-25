<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Lazerg\LaravelEnumPro\Support\EnumIndex;
use Tests\Fixtures\CustomOptionsEnum;
use Tests\Fixtures\DifficultyEnum;
use Tests\Fixtures\EmptyEnum;
use Tests\Fixtures\LabeledEnum;
use Tests\Fixtures\PriorityEnum;
use Tests\Fixtures\SizeEnum;
use Tests\Fixtures\StatusEnum;

it('can get the label of a case', function () {
    expect(DifficultyEnum::VERY_EASY->label())->toBe('Very Easy')
        ->and(StatusEnum::OnHold->label())->toBe('On Hold')
        ->and(StatusEnum::HTTPError->label())->toBe('HTTP Error')
        ->and(SizeEnum::LARGE->label())->toBe('Large');
});

it('can turn case names of any style into headline labels', function (string $name, string $label) {
    expect(EnumIndex::headline($name))->toBe($label);
})->with([
    ['VERY_EASY', 'Very Easy'],
    ['VeryEasy', 'Very Easy'],
    ['very_easy', 'Very Easy'],
    ['veryEasy', 'Very Easy'],
    ['HTTPError', 'HTTP Error'],
    ['HTTP_ERROR', 'Http Error'],
    ['LEVEL_1', 'Level 1'],
    ['Level2Boss', 'Level2 Boss'],
    ['A', 'A'],
    ['B2B', 'B2b'],
    ['SIZE_2XL', 'Size 2xl'],
    ['AUTH_2FA', 'Auth 2fa'],
    ['UTF8MB4', 'Utf8mb4'],
]);

it('can get all enum options as a collection', function () {
    expect(DifficultyEnum::options())
        ->toBeInstanceOf(Collection::class)
        ->all()->toBe(DifficultyEnum::optionsToArray());
});

it('can get all enum options as key-value array with formatted labels', function () {
    expect(DifficultyEnum::optionsToArray())->toBe([
        1 => 'Very Easy',
        2 => 'Easy',
        3 => 'Medium',
        4 => 'Strong',
        5 => 'Very Strong',
    ]);
});

it('can get options of string-backed, pure and empty enums', function () {
    expect(StatusEnum::optionsToArray())->toBe([
        'active' => 'Active',
        'on-hold' => 'On Hold',
        'http-error' => 'HTTP Error',
    ])
        ->and(SizeEnum::optionsToArray())->toBe(['SMALL' => 'Small', 'MEDIUM' => 'Medium', 'LARGE' => 'Large'])
        ->and(EmptyEnum::optionsToArray())->toBe([]);
});

it('can use the label() an enum defines itself in every option method', function () {
    expect(PriorityEnum::optionsToArray())->toBe([1 => 'Can wait', 2 => 'Urgent'])
        ->and(PriorityEnum::getOption(2))->toBe('Urgent')
        ->and(PriorityEnum::selectionsToArray()[0])->toBe(['value' => 1, 'display' => 'Can wait']);
});

it('can get a single option label by its value', function () {
    expect(DifficultyEnum::getOption(DifficultyEnum::VERY_STRONG()))->toBe('Very Strong')
        ->and(DifficultyEnum::getOption('5'))->toBe('Very Strong')
        ->and(DifficultyEnum::getOption(99))->toBeNull();
});

it('can get multiple option labels by their values', function () {
    expect(DifficultyEnum::getOptions([DifficultyEnum::MEDIUM(), DifficultyEnum::VERY_STRONG()]))
        ->toBe(['Medium', 'Very Strong']);
});

it('can get multiple option labels in declaration order, skipping unknown values', function () {
    expect(DifficultyEnum::getOptions([5, 99, 3]))->toBe(['Medium', 'Very Strong']);
});

it('can get all enum selections as a collection for form inputs', function () {
    expect(DifficultyEnum::selections())
        ->toBeInstanceOf(Collection::class)
        ->all()->toBe(DifficultyEnum::selectionsToArray());
});

it('can get all enum selections as array with value and display keys', function () {
    expect(DifficultyEnum::selectionsToArray())->toBe([
        ['value' => 1, 'display' => 'Very Easy'],
        ['value' => 2, 'display' => 'Easy'],
        ['value' => 3, 'display' => 'Medium'],
        ['value' => 4, 'display' => 'Strong'],
        ['value' => 5, 'display' => 'Very Strong'],
    ])
        ->and(SizeEnum::selectionsToArray()[0])->toBe(['value' => 'SMALL', 'display' => 'Small']);
});

it('can take a label from the #[Label] attribute of a case', function () {
    expect(LabeledEnum::UNKNOWN->label())->toBe('Hard to say')
        ->and(LabeledEnum::KNOWN->label())->toBe('Known')
        ->and(LabeledEnum::optionsToArray())->toBe([0 => 'Hard to say', 1 => 'Known']);
});

it('can follow an optionsToArray() the enum redefines in every method built on it', function () {
    expect(CustomOptionsEnum::getOption(1))->toBe('Enabled')
        ->and(CustomOptionsEnum::getOption(CustomOptionsEnum::INACTIVE))->toBe('Disabled')
        ->and(CustomOptionsEnum::getOptions([2]))->toBe(['Disabled'])
        ->and(CustomOptionsEnum::options()->all())->toBe([1 => 'Enabled', 2 => 'Disabled'])
        ->and(CustomOptionsEnum::selectionsToArray())->toBe([
            ['value' => 1, 'display' => 'Enabled'],
            ['value' => 2, 'display' => 'Disabled'],
        ]);
});
