<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro;

use Illuminate\Support\ServiceProvider;
use Lazerg\LaravelEnumPro\Console\AnnotateCommand;
use Lazerg\LaravelEnumPro\Console\IdeHelperCommand;

/**
 * Registers the enum:annotate and enum:ide-helper commands. Laravel discovers it through
 * composer.json.
 */
class EnumProServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([AnnotateCommand::class, IdeHelperCommand::class]);
        }
    }
}
