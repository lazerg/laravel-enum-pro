<?php

declare(strict_types=1);

/*
 * Loads the package and the benchmark classes in every PHPBench process.
 *
 * LEP_AUTOLOAD may point at another checkout's vendor/autoload.php. The benchmark workflow
 * uses it to run these same benchmarks against a pull request's base branch.
 */

require getenv('LEP_AUTOLOAD') ?: __DIR__.'/../vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'Lazerg\\LaravelEnumPro\\Benchmarks\\';

    if (! str_starts_with($class, $prefix)) {
        return;
    }

    $file = __DIR__.'/'.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';

    if (is_file($file)) {
        require $file;
    }
});
