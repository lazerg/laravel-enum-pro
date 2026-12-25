<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\FileLoader;
use Illuminate\Translation\Translator;
use Tests\Fixtures\DifficultyEnum;
use Tests\Fixtures\LabeledEnum;
use Tests\Fixtures\PriorityEnum;
use Tests\Fixtures\StatusEnum;

beforeEach(function () {
    $loader = new FileLoader(new Filesystem, __DIR__.'/../Fixtures/lang');

    $translator = new Translator($loader, 'en');
    $translator->setFallback('en');

    $this->app->instance('translator', $translator);
});

it('can translate labels from the enums translation file', function () {
    $this->app->setLocale('uz');

    expect(DifficultyEnum::VERY_EASY->label())->toBe('Juda oson')
        ->and(DifficultyEnum::MEDIUM->label())->toBe('O‘rtacha')
        ->and(DifficultyEnum::STRONG->label())->toBe('Strong')
        ->and(StatusEnum::OnHold->label())->toBe('Kutilmoqda');
});

it('can translate headline and #[Label] texts through JSON translation files', function () {
    $this->app->setLocale('uz');

    expect(DifficultyEnum::EASY->label())->toBe('Oson')
        ->and(LabeledEnum::UNKNOWN->label())->toBe('Aytish qiyin')
        ->and(LabeledEnum::KNOWN->label())->toBe('Known');
});

it('can get a label in a given locale without changing the app locale', function () {
    expect(DifficultyEnum::VERY_EASY->label('uz'))->toBe('Juda oson')
        ->and(DifficultyEnum::VERY_EASY->label())->toBe('Very Easy')
        ->and($this->app->getLocale())->toBe('en');
});

it('can build options and selections in the current locale', function () {
    expect(DifficultyEnum::optionsToArray()[1])->toBe('Very Easy');

    $this->app->setLocale('uz');

    expect(DifficultyEnum::optionsToArray())->toBe([
        1 => 'Juda oson',
        2 => 'Oson',
        3 => 'O‘rtacha',
        4 => 'Strong',
        5 => 'Very Strong',
    ])
        ->and(DifficultyEnum::selectionsToArray()[0])->toBe(['value' => 1, 'display' => 'Juda oson'])
        ->and(DifficultyEnum::getOption(3))->toBe('O‘rtacha');

    $this->app->setLocale('en');

    expect(DifficultyEnum::optionsToArray()[1])->toBe('Very Easy');
});

it('can pick up translations from a new translator instance', function () {
    $this->app->setLocale('uz');

    expect(DifficultyEnum::VERY_EASY->label())->toBe('Juda oson');

    $translator = new Translator(new ArrayLoader, 'uz');
    $translator->addLines(['enums.'.DifficultyEnum::class.'.VERY_EASY' => 'Osongina'], 'uz');
    $this->app->instance('translator', $translator);

    expect(DifficultyEnum::VERY_EASY->label())->toBe('Osongina');
});

it('can leave the label() an enum defines itself untouched by translations', function () {
    $this->app->setLocale('uz');

    expect(PriorityEnum::LOW->label())->toBe('Can wait')
        ->and(PriorityEnum::optionsToArray())->toBe([1 => 'Can wait', 2 => 'Urgent']);
});

it('can translate labels without firing the app missing translation handler', function () {
    if (! method_exists(Translator::class, 'handleMissingKeysUsing')) {
        $this->markTestSkipped('This Laravel version has no missing translation handler.');
    }

    $this->app['translator']->handleMissingKeysUsing(fn (string $key) => throw new RuntimeException("Missing {$key}"));
    $this->app->setLocale('uz');

    expect(DifficultyEnum::STRONG->label())->toBe('Strong')
        ->and(DifficultyEnum::optionsToArray()[1])->toBe('Juda oson');
});

it('can prefer the current locale over an enums.php entry of the fallback locale', function () {
    $this->app->setLocale('uz');

    expect(StatusEnum::Active->label())->toBe('Faol')
        ->and(StatusEnum::HTTPError->label())->toBe('Server error')
        ->and(StatusEnum::Active->label('en'))->toBe('Active now');
});
