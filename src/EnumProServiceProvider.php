<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro;

use Illuminate\Support\ServiceProvider;
use Lazerg\LaravelEnumPro\Console\AnnotateCommand;

/**
 * Registers the enum:annotate command. Laravel discovers it through composer.json.
 */
class EnumProServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([AnnotateCommand::class]);
        }
    }
}
