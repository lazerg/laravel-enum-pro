<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro\Support;

use Illuminate\Container\Container;
use Illuminate\Contracts\Translation\Translator as TranslatorContract;

/**
 * Finds the translator of the running Laravel app, so labels can be translated.
 *
 * @internal
 */
final class Translator
{
    /**
     * Returns the app's translator, or null outside a Laravel app.
     */
    public static function current(): ?TranslatorContract
    {
        if (! class_exists(Container::class)) {
            return null;
        }

        $container = Container::getInstance();

        if (! $container->bound('translator')) {
            return null;
        }

        $translator = $container->make('translator');

        return $translator instanceof TranslatorContract ? $translator : null;
    }
}
