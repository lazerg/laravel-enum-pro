<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;

/**
 * Writes an enum into a fresh folder, loads it, and returns the folder and the file.
 *
 * @return array{0: string, 1: string}
 */
function writeEnum(string $declaration): array
{
    $folder = sys_get_temp_dir().'/enum-annotate-'.bin2hex(random_bytes(6));
    $namespace = 'AnnotateFixtures\\N'.bin2hex(random_bytes(6));
    mkdir($folder);

    $file = $folder.'/Status.php';
    file_put_contents($file, "<?php\n\nnamespace {$namespace};\n\nuse Lazerg\\LaravelEnumPro\\EnumPro;\n\n{$declaration}\n");

    require $file;

    return [$folder, $file];
}

/**
 * Runs enum:annotate on one folder and returns its exit code and output.
 *
 * @return array{0: int, 1: string}
 */
function annotate(string $folder, bool $check = false): array
{
    $code = Artisan::call('enum:annotate', ['--path' => [$folder], '--check' => $check]);

    return [$code, Artisan::output()];
}

it('can add @method tags to an enum without a docblock', function () {
    [$folder, $file] = writeEnum(<<<'PHP'
        enum Status: int
        {
            use EnumPro;

            case ACTIVE = 1;
            case INACTIVE = 2;
        }
        PHP);

    [$code] = annotate($folder);

    expect($code)->toBe(0)
        ->and(file_get_contents($file))->toContain(<<<'PHP'
            /**
             * @method static int ACTIVE()
             * @method static int INACTIVE()
             */
            enum Status: int
            PHP);
});

it('can keep the docblock text and put the tags below it', function () {
    [$folder, $file] = writeEnum(<<<'PHP'
        /**
         * Statuses of an order.
         */
        enum Status: string
        {
            use EnumPro;

            case Active = 'active';
        }
        PHP);

    annotate($folder);

    expect(file_get_contents($file))->toContain(<<<'PHP'
        /**
         * Statuses of an order.
         *
         * @method static string Active()
         */
        enum Status: string
        PHP);
});

it('can replace the tags it wrote before and leave other tags alone', function () {
    [$folder, $file] = writeEnum(<<<'PHP'
        /**
         * @see https://example.com
         *
         * @method static int REMOVED()
         */
        enum Status: int
        {
            use EnumPro;

            case KEPT = 1;
        }
        PHP);

    annotate($folder);

    expect(file_get_contents($file))->toContain(<<<'PHP'
        /**
         * @see https://example.com
         *
         * @method static int KEPT()
         */
        PHP)
        ->not->toContain('REMOVED');
});

it('can annotate a pure enum with string return types', function () {
    [$folder, $file] = writeEnum(<<<'PHP'
        enum Status
        {
            use EnumPro;

            case SMALL;
        }
        PHP);

    annotate($folder);

    expect(file_get_contents($file))->toContain('@method static string SMALL()');
});

it('can put the docblock above the attributes of an enum', function () {
    [$folder, $file] = writeEnum(<<<'PHP'
        #[ExampleAttribute(['a' => 1])]
        enum Status: int
        {
            use EnumPro;

            case ACTIVE = 1;
        }
        PHP);

    annotate($folder);

    expect(file_get_contents($file))->toContain(<<<'PHP'
        /**
         * @method static int ACTIVE()
         */
        #[ExampleAttribute(['a' => 1])]
        enum Status: int
        PHP);
});

it('can warn about a case that a method of the same name shadows, and skip its tag', function () {
    [$folder, $file] = writeEnum(<<<'PHP'
        enum Status: int
        {
            use EnumPro;

            case ACTIVE = 1;
            case RANDOM = 2;
        }
        PHP);

    [, $output] = annotate($folder);

    expect($output)->toContain('::RANDOM() calls a method, not the case')
        ->and(file_get_contents($file))
        ->toContain('@method static int ACTIVE()')
        ->not->toContain('RANDOM()');
});

it('can leave enums alone that do not use the static calls', function () {
    [$folder, $file] = writeEnum(<<<'PHP'
        enum Status: int
        {
            case ACTIVE = 1;
        }
        PHP);

    $before = file_get_contents($file);
    [$code, $output] = annotate($folder);

    expect($code)->toBe(0)
        ->and(file_get_contents($file))->toBe($before)
        ->and($output)->toContain('up to date');
});

it('can check for outdated docblocks without writing, failing until they are annotated', function () {
    [$folder, $file] = writeEnum(<<<'PHP'
        enum Status: int
        {
            use EnumPro;

            case ACTIVE = 1;
        }
        PHP);

    $before = file_get_contents($file);
    [$code, $output] = annotate($folder, check: true);

    expect($code)->toBe(1)
        ->and($output)->toContain('Outdated')
        ->and(file_get_contents($file))->toBe($before);

    annotate($folder);

    expect(annotate($folder, check: true)[0])->toBe(0);
});

/**
 * Writes a whole PHP file into a fresh folder without loading it, and returns both paths.
 *
 * @return array{0: string, 1: string}
 */
function writeSource(string $source, string $name = 'Status.php'): array
{
    $folder = sys_get_temp_dir().'/enum-annotate-'.bin2hex(random_bytes(6));
    mkdir($folder);
    file_put_contents($folder.'/'.$name, $source);

    return [$folder, $folder.'/'.$name];
}

it('can settle on case names with non-ASCII letters', function () {
    [$folder, $file] = writeEnum(<<<'PHP'
        enum Status: int
        {
            use EnumPro;

            case Ünknown = 1;
        }
        PHP);

    annotate($folder);
    annotate($folder);

    expect(substr_count(file_get_contents($file), '@method static int Ünknown()'))->toBe(1)
        ->and(annotate($folder, check: true)[0])->toBe(0);
});

it('can keep CRLF line endings and settle on them', function () {
    $namespace = 'AnnotateFixtures\\N'.bin2hex(random_bytes(6));
    $source = "<?php\r\n\r\nnamespace {$namespace};\r\n\r\nuse Lazerg\\LaravelEnumPro\\EnumPro;\r\n\r\n"
        ."/**\r\n * Statuses.\r\n */\r\nenum Status: int\r\n{\r\n    use EnumPro;\r\n\r\n    case ACTIVE = 1;\r\n}\r\n";
    [$folder, $file] = writeSource($source);
    require $file;

    annotate($folder);
    $annotated = file_get_contents($file);

    expect($annotated)->toContain("/**\r\n * Statuses.\r\n *\r\n * @method static int ACTIVE()\r\n */\r\nenum Status")
        ->and(preg_match("/(?<!\r)\n/", $annotated))->toBe(0)
        ->and(annotate($folder, check: true)[0])->toBe(0);
});

it('can annotate every enum of a file that only autoloads through its last enum', function () {
    $namespace = 'AnnotateFixtures\\N'.bin2hex(random_bytes(6));
    [$folder, $file] = writeSource(<<<PHP
        <?php

        namespace {$namespace};

        use Lazerg\\LaravelEnumPro\\EnumPro;

        enum SubStatus: int
        {
            use EnumPro;

            case CHILD = 1;
        }

        enum Status: int
        {
            use EnumPro;

            case PARENT = 1;
        }
        PHP);

    spl_autoload_register(function (string $class) use ($namespace, $file) {
        if ($class === $namespace.'\\Status') {
            require $file;
        }
    });

    annotate($folder);

    expect(file_get_contents($file))
        ->toContain("/**\n * @method static int CHILD()\n */\nenum SubStatus")
        ->toContain("/**\n * @method static int PARENT()\n */\nenum Status");
});

it('can tell apart enums with the same name in two namespace blocks of one file', function () {
    $prefix = 'AnnotateFixtures\\N'.bin2hex(random_bytes(6));
    [$folder, $file] = writeSource(<<<PHP
        <?php

        namespace {$prefix}\\A {
            use Lazerg\\LaravelEnumPro\\EnumPro;

            enum Status: int
            {
                use EnumPro;

                case ALPHA = 1;
            }
        }

        namespace {$prefix}\\B {
            use Lazerg\\LaravelEnumPro\\EnumPro;

            enum Status: string
            {
                use EnumPro;

                case BETA = 'b';
            }
        }
        PHP);
    require $file;

    annotate($folder);

    expect(file_get_contents($file))
        ->toContain("    /**\n     * @method static int ALPHA()\n     */\n    enum Status: int")
        ->toContain("    /**\n     * @method static string BETA()\n     */\n    enum Status: string");
});

it('can tag a case that only a private method of the same name matches', function () {
    [$folder, $file] = writeEnum(<<<'PHP'
        enum Status: int
        {
            use EnumPro;

            case ACTIVE = 1;

            private static function active(): void {}
        }
        PHP);

    [, $output] = annotate($folder);

    expect(file_get_contents($file))->toContain('@method static int ACTIVE()')
        ->and($output)->not->toContain('calls a method');
});

it('can find the namespace when a method named namespace comes first', function () {
    $namespace = 'AnnotateFixtures\\N'.bin2hex(random_bytes(6));
    [$folder, $file] = writeSource(<<<PHP
        <?php

        namespace {$namespace};

        use Lazerg\\LaravelEnumPro\\EnumPro;

        final class Helper
        {
            public static function namespace(): string
            {
                return self::class;
            }
        }

        enum Status: int
        {
            use EnumPro;

            case ACTIVE = 1;
        }
        PHP);
    require $file;

    annotate($folder);

    expect(file_get_contents($file))->toContain('@method static int ACTIVE()');
});

it('can keep a hand-written @method tag of a case instead of adding another', function () {
    [$folder, $file] = writeEnum(<<<'PHP'
        /**
         * @method static int ACTIVE() The active state.
         */
        enum Status: int
        {
            use EnumPro;

            case ACTIVE = 1;
            case PAUSED = 2;
        }
        PHP);

    annotate($folder);

    expect(file_get_contents($file))->toContain(<<<'PHP'
        /**
         * @method static int ACTIVE() The active state.
         *
         * @method static int PAUSED()
         */
        PHP)
        ->and(substr_count(file_get_contents($file), 'ACTIVE()'))->toBe(1);
});

it('can put one docblock above attribute groups that have a comment between them', function () {
    [$folder, $file] = writeEnum(<<<'PHP'
        #[First]
        // A note between attributes.
        #[Second]
        enum Status: int
        {
            use EnumPro;

            case ACTIVE = 1;
        }
        PHP);

    annotate($folder);

    expect(file_get_contents($file))->toContain(<<<'PHP'
        /**
         * @method static int ACTIVE()
         */
        #[First]
        PHP)
        ->and(substr_count(file_get_contents($file), '/**'))->toBe(1);
});
