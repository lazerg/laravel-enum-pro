<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;

/**
 * Runs enum:ide-helper on the given folders into a fresh file, and returns its path and output.
 *
 * @param  list<string>  $folders
 * @return array{0: string, 1: string}
 */
function ideHelper(array $folders): array
{
    $file = sys_get_temp_dir().'/enum-pro-'.bin2hex(random_bytes(6)).'/_ide_helper_enums.php';

    Artisan::call('enum:ide-helper', ['--path' => $folders, '--filename' => $file]);

    return [$file, Artisan::output()];
}

/**
 * Runs PHP code in a separate process and returns what it printed, errors included.
 */
function runPhp(string $code): string
{
    $script = sys_get_temp_dir().'/enum-pro-'.bin2hex(random_bytes(6)).'.php';
    file_put_contents($script, $code);
    exec(escapeshellarg(PHP_BINARY).' -d display_errors=1 '.escapeshellarg($script).' 2>&1', $output);

    return implode("\n", $output);
}

it('can write a stub with @method tags for each enum in the scanned folders', function () {
    [$intFolder, , $intNamespace] = writeEnum(<<<'PHP'
        enum Status: int
        {
            use EnumPro;

            case ACTIVE = 1;
            case PAUSED = 2;
        }
        PHP);
    [$stringFolder, , $stringNamespace] = writeEnum(<<<'PHP'
        enum Status: string
        {
            use EnumPro;

            case Draft = 'draft';
        }
        PHP);

    [$file, $output] = ideHelper([$intFolder, $stringFolder]);

    expect($output)->toContain('Wrote 2 enums to')
        ->and(file_get_contents($file))->toContain(<<<PHP
            namespace {$intNamespace} {
                /**
                 * @method static int ACTIVE()
                 * @method static int PAUSED()
                 */
                enum Status: int {}
            }
            PHP)
        ->toContain(<<<PHP
            namespace {$stringNamespace} {
                /**
                 * @method static string Draft()
                 */
                enum Status: string {}
            }
            PHP);
});

it('can describe a pure enum, whose calls return the case name', function () {
    [$folder, , $namespace] = writeEnum(<<<'PHP'
        enum Status
        {
            use EnumPro;

            case SMALL;
        }
        PHP);

    [$file] = ideHelper([$folder]);

    expect(file_get_contents($file))->toContain(<<<PHP
        namespace {$namespace} {
            /**
             * @method static string SMALL()
             */
            enum Status {}
        }
        PHP);
});

it('can write a file that PHP parses without errors', function () {
    [$folder] = writeEnum(<<<'PHP'
        enum Status: int
        {
            use EnumPro;

            case ACTIVE = 1;
        }
        PHP);

    [$file] = ideHelper([$folder]);
    exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($file).' 2>&1', $output, $code);

    expect($code)->toBe(0);
});

it('can stop at its guard when included, even after the real enums are loaded', function () {
    [$folder, $enumFile] = writeEnum(<<<'PHP'
        enum Status: int
        {
            use EnumPro;

            case ACTIVE = 1;
        }
        PHP);

    [$file] = ideHelper([$folder]);

    // Loads only the package's own classes, so nothing else in vendor can print a notice.
    $output = runPhp(strtr(<<<'PHP'
        <?php

        spl_autoload_register(function (string $class): void {
            $prefix = 'Lazerg\\LaravelEnumPro\\';

            if (str_starts_with($class, $prefix)) {
                require SOURCE.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
            }
        });

        require ENUM_FILE;
        include HELPER_FILE;
        echo 'not stopped';
        PHP, [
        'SOURCE' => var_export(dirname(__DIR__, 2).'/src/', true),
        'ENUM_FILE' => var_export($enumFile, true),
        'HELPER_FILE' => var_export($file, true),
    ]));

    expect($output)->toBe('This file only describes enums for IDEs, it must never be included.');
});

it('can group enums by namespace and sort them, so the file only changes with the enums', function () {
    $prefix = 'EnumProFixtures\\N'.bin2hex(random_bytes(6));
    [$folder, $file] = writeSource(<<<PHP
        <?php

        namespace {$prefix}\\Billing {
            use Lazerg\\LaravelEnumPro\\EnumPro;

            enum Zone: int { use EnumPro; case EU = 1; }

            enum Currency: string { use EnumPro; case USD = 'usd'; }
        }

        namespace {$prefix}\\Accounts {
            use Lazerg\\LaravelEnumPro\\EnumPro;

            enum Role: int { use EnumPro; case ADMIN = 1; }
        }
        PHP);
    require $file;

    [$first] = ideHelper([$folder]);
    [$second] = ideHelper([$folder]);
    $helper = file_get_contents($first);

    expect(strpos($helper, "{$prefix}\\Accounts {"))->toBeLessThan(strpos($helper, "{$prefix}\\Billing {"))
        ->and(strpos($helper, 'enum Currency: string {}'))->toBeLessThan(strpos($helper, 'enum Zone: int {}'))
        ->and(substr_count($helper, "namespace {$prefix}\\Billing {"))->toBe(1)
        ->and(file_get_contents($second))->toBe($helper);
});

it('can describe an enum of the global namespace in valid PHP', function () {
    $name = 'GlobalStatus'.bin2hex(random_bytes(6));
    [$folder, $enumFile] = writeSource(<<<PHP
        <?php

        enum {$name}: int
        {
            use \\Lazerg\\LaravelEnumPro\\EnumPro;

            case ON = 1;
        }
        PHP, "{$name}.php");
    require $enumFile;

    [$file] = ideHelper([$folder]);
    exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($file).' 2>&1', $output, $code);

    expect(file_get_contents($file))->toContain(<<<PHP
        namespace {
            /**
             * @method static int ON()
             */
            enum {$name}: int {}
        }
        PHP)
        ->and($code)->toBe(0);
});

it('can leave out enums without the static calls and cases that public methods shadow', function () {
    [$folder, , $namespace] = writeEnum(<<<'PHP'
        enum Status: int
        {
            use EnumPro;

            case ACTIVE = 1;
            case RANDOM = 2;
        }

        enum Plain: int
        {
            case ACTIVE = 1;
        }
        PHP);

    [$file, $output] = ideHelper([$folder]);
    $helper = file_get_contents($file);

    expect($output)->toContain("{$namespace}\\Status::RANDOM() calls a method, not the case")
        ->and($helper)->toContain('@method static int ACTIVE()')
        ->not->toContain('RANDOM()')
        ->not->toContain('enum Plain');
});

it('can leave out an enum when every one of its cases is shadowed', function () {
    [$folder] = writeEnum(<<<'PHP'
        enum Status: int
        {
            use EnumPro;

            case VALUES = 1;
        }
        PHP);

    [$file, $output] = ideHelper([$folder]);

    expect($output)->toContain('Wrote 0 enums to')
        ->and(file_get_contents($file))->not->toContain('enum Status');
});

it('can write only the guard when the folders hold no enums', function () {
    $folder = sys_get_temp_dir().'/enum-pro-'.bin2hex(random_bytes(6));
    mkdir($folder);

    [$file, $output] = ideHelper([$folder]);

    expect($output)->toContain('Wrote 0 enums to')
        ->and(file_get_contents($file))->toContain("namespace {\n    exit(")
        ->not->toContain('@method');
});

it('can warn about a folder that does not exist and still write the file', function () {
    [$file, $output] = ideHelper(['no/such/folder']);

    expect($output)->toContain('it is not a folder')
        ->and($file)->toBeFile();
});

it('can scan app/ and write _ide_helper_enums.php to the project root by default', function () {
    $file = base_path('_ide_helper_enums.php');

    try {
        $code = Artisan::call('enum:ide-helper');

        expect($code)->toBe(0)
            ->and($file)->toBeFile()
            ->and(Artisan::output())->toContain('to _ide_helper_enums.php');
    } finally {
        @unlink($file);
    }
});

it('can make PHPStan understand Enum::CASE() calls through the file as a stub', function () {
    $phpstan = dirname(__DIR__, 2).'/vendor/bin/phpstan';

    if (! is_file($phpstan)) {
        $this->markTestSkipped('PHPStan is not installed.');
    }

    [$folder, $enumFile, $namespace] = writeEnum(<<<'PHP'
        enum Status: int
        {
            use EnumPro;

            case ACTIVE = 1;
        }
        PHP);
    [$stub] = ideHelper([$folder]);

    file_put_contents("{$folder}/use.php", "<?php\n\nfunction activeStatus(): int\n{\n    return \\{$namespace}\\Status::ACTIVE();\n}\n");
    file_put_contents("{$folder}/bootstrap.php", "<?php\n\nrequire '".dirname(__DIR__, 2)."/vendor/autoload.php';\nrequire '{$enumFile}';\n");
    file_put_contents("{$folder}/phpstan.neon", "parameters:\n    level: max\n    paths:\n        - use.php\n    bootstrapFiles:\n        - bootstrap.php\n");

    $analyse = fn (string $config) => exec(
        escapeshellarg($phpstan).' analyse --no-progress --error-format=raw -c '.escapeshellarg($config).' 2>&1',
        $lines,
        $code,
    ) === false ? 1 : $code;

    expect($analyse("{$folder}/phpstan.neon"))->toBe(1);

    file_put_contents("{$folder}/phpstan.neon", "    stubFiles:\n        - {$stub}\n", FILE_APPEND);

    expect($analyse("{$folder}/phpstan.neon"))->toBe(0);
});
