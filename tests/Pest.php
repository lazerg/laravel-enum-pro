<?php

declare(strict_types=1);

use Tests\TestCase;

/*
 * Unit tests run without Laravel. Feature tests boot an app through Orchestra Testbench, for
 * the translator and Artisan.
 */
uses(TestCase::class)->in('Feature');

/**
 * Writes an enum into a fresh folder, loads it, and returns the folder, the file and its namespace.
 *
 * @return array{0: string, 1: string, 2: string}
 */
function writeEnum(string $declaration): array
{
    $folder = sys_get_temp_dir().'/enum-pro-'.bin2hex(random_bytes(6));
    $namespace = 'EnumProFixtures\\N'.bin2hex(random_bytes(6));
    mkdir($folder);

    $file = $folder.'/Status.php';
    file_put_contents($file, "<?php\n\nnamespace {$namespace};\n\nuse Lazerg\\LaravelEnumPro\\EnumPro;\n\n{$declaration}\n");

    require $file;

    return [$folder, $file, $namespace];
}

/**
 * Writes a whole PHP file into a fresh folder without loading it, and returns both paths.
 *
 * @return array{0: string, 1: string}
 */
function writeSource(string $source, string $name = 'Status.php'): array
{
    $folder = sys_get_temp_dir().'/enum-pro-'.bin2hex(random_bytes(6));
    mkdir($folder);
    file_put_contents($folder.'/'.$name, $source);

    return [$folder, $folder.'/'.$name];
}
