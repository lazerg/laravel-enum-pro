<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use ReflectionEnum;
use UnitEnum;

/**
 * Writes _ide_helper_enums.php, a stub file that tells IDEs about every Enum::CASE() call.
 *
 * Unlike enum:annotate it leaves the enums untouched. A guard at the top of the file stops it
 * if anything ever includes it, before the stubs could clash with the real enums.
 */
class IdeHelperCommand extends Command
{
    /** Opens every generated file. The exit guard runs before any stub is declared. */
    private const HEADER = <<<'PHP'
        <?php

        /* @noinspection ALL */
        // @formatter:off
        // phpcs:ignoreFile

        /**
         * Tells IDEs about the Enum::CASE() calls that __callStatic answers at runtime.
         *
         * Written by php artisan enum:ide-helper from lazerg/laravel-enum-pro. Regenerate it after
         * changing enum cases, keep it out of version control, and never include it.
         */

        namespace {
            exit('This file only describes enums for IDEs, it must never be included.');
        }

        PHP;

    /** @var string */
    protected $signature = 'enum:ide-helper
        {--path=* : Folders to scan, app/ by default}
        {--filename=_ide_helper_enums.php : File to write, relative to the project root}';

    /** @var string */
    protected $description = 'Generate an IDE helper file for Enum::CASE() calls';

    public function handle(Filesystem $files): int
    {
        $scanner = new EnumScanner($this->laravel, $files, $this->warn(...));
        $enums = [];

        /** @var list<string> $folders */
        $folders = (array) $this->option('path') ?: [app_path()];

        foreach ($scanner->scan($folders) as $found) {
            foreach ($found as $enum) {
                $enums[$enum] = $scanner->tags($enum);
            }
        }

        $filename = $this->option('filename');
        $filename = is_string($filename) && $filename !== '' ? $filename : '_ide_helper_enums.php';
        $path = self::isAbsolute($filename) ? $filename : $this->laravel->basePath($filename);

        $files->ensureDirectoryExists(dirname($path));
        $files->put($path, $this->render($enums));

        $count = count(array_filter($enums));
        $this->info("Wrote {$count} ".($count === 1 ? 'enum' : 'enums')." to {$filename}.");

        return self::SUCCESS;
    }

    /**
     * Renders one namespace block per namespace and one stub per enum, sorted for stable diffs.
     *
     * An enum whose cases are all shadowed by methods has nothing to describe, so it is left out.
     *
     * @param  array<class-string<UnitEnum>, array<string, string>>  $enums
     */
    private function render(array $enums): string
    {
        ksort($enums);
        $namespaces = [];

        foreach ($enums as $enum => $tags) {
            if ($tags === []) {
                continue;
            }

            $separator = strrpos($enum, '\\');
            $namespace = $separator === false ? '' : substr($enum, 0, $separator);
            $name = $separator === false ? $enum : substr($enum, $separator + 1);
            $backing = (new ReflectionEnum($enum))->isBacked() ? ': '.EnumScanner::returnType($enum) : '';
            $lines = array_map(fn (string $tag) => "     * {$tag}", $tags);

            $namespaces[$namespace][] = "    /**\n".implode("\n", $lines)."\n     */\n    enum {$name}{$backing} {}";
        }

        $file = self::HEADER;

        foreach ($namespaces as $namespace => $stubs) {
            $file .= "\nnamespace ".($namespace === '' ? '' : "{$namespace} ")."{\n".implode("\n\n", $stubs)."\n}\n";
        }

        return $file;
    }

    /**
     * Tells whether a path starts at the root, on Unix or on Windows.
     */
    private static function isAbsolute(string $path): bool
    {
        return str_starts_with($path, '/') || str_starts_with($path, '\\') || preg_match('/^[a-zA-Z]:[\\\\\/]/', $path) === 1;
    }
}
