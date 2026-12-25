<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro\Console;

use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\Filesystem;
use Lazerg\LaravelEnumPro\EnumStaticCalls;
use PhpToken;
use ReflectionEnum;
use ReflectionNamedType;
use UnitEnum;

/**
 * Finds the enums that use Enum::CASE() calls in a set of folders and builds their @method tags.
 *
 * Both enum:annotate and enum:ide-helper read the same enums and write the same tags.
 *
 * @internal
 */
final class EnumScanner
{
    /** Matches a PHP identifier, including the non-ASCII bytes PHP allows in names. */
    public const IDENTIFIER = '[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*';

    /**
     * @param  Closure(string): void  $warn
     */
    public function __construct(
        private readonly Application $app,
        private readonly Filesystem $files,
        private readonly Closure $warn,
    ) {}

    /**
     * Finds the enums using EnumStaticCalls in the given folders, grouped by file.
     *
     * A folder that does not exist as given is looked up in the project root.
     *
     * @param  list<string>  $folders
     * @return array<string, list<class-string<UnitEnum>>>
     */
    public function scan(array $folders): array
    {
        $found = [];

        foreach ($folders as $folder) {
            $folder = $this->files->isDirectory($folder) ? $folder : $this->app->basePath($folder);

            if (! $this->files->isDirectory($folder)) {
                ($this->warn)("Skipped {$folder}, it is not a folder.");

                continue;
            }

            foreach ($this->files->allFiles($folder) as $file) {
                if ($file->getExtension() !== 'php' || ! str_contains($contents = $file->getContents(), 'enum')) {
                    continue;
                }

                $enums = array_keys(self::declarations(array_values(PhpToken::tokenize($contents))));

                // Autoloading one enum loads the whole file, which declares the others too.
                foreach ($enums as $enum) {
                    enum_exists($enum);
                }

                foreach ($enums as $enum) {
                    if ($this->usesStaticCalls($enum, $file->getRealPath())) {
                        $found[$file->getRealPath()][] = $enum;
                    }
                }
            }
        }

        return $found;
    }

    /**
     * Builds an @method tag per case, keyed by case name, and warns about shadowed cases.
     *
     * Only a public method shadows a case. A private or protected one is out of reach from
     * outside the enum, so PHP still calls __callStatic there.
     *
     * @param  class-string<UnitEnum>  $enum
     * @return array<string, string>
     */
    public function tags(string $enum): array
    {
        $reflection = new ReflectionEnum($enum);
        $tags = [];

        foreach ($reflection->getCases() as $case) {
            $name = $case->getName();

            if ($reflection->hasMethod($name) && $reflection->getMethod($name)->isPublic()) {
                ($this->warn)("{$enum}::{$name}() calls a method, not the case. Use {$enum}::{$name}->value instead.");

                continue;
            }

            $tags[$name] = '@method static '.self::returnType($enum)." {$name}()";
        }

        return $tags;
    }

    /**
     * Returns what Enum::CASE() returns, the backing type or string for a pure enum.
     *
     * @param  class-string<UnitEnum>  $enum
     */
    public static function returnType(string $enum): string
    {
        $type = (new ReflectionEnum($enum))->getBackingType();

        return $type instanceof ReflectionNamedType ? $type->getName() : 'string';
    }

    /**
     * Maps each enum the source declares to the position of its enum keyword.
     *
     * @param  list<PhpToken>  $tokens
     * @return array<string, int>
     */
    public static function declarations(array $tokens): array
    {
        $namespace = '';
        $declarations = [];

        foreach ($tokens as $index => $token) {
            if (! $token->is([T_NAMESPACE, T_ENUM]) || ! self::startsStatement($tokens, $index)) {
                continue;
            }

            $name = self::nextName($tokens, $index);

            if ($token->is(T_NAMESPACE)) {
                $namespace = $name === '' ? '' : $name.'\\';
            } elseif ($name !== '') {
                $declarations[$namespace.$name] = $index;
            }
        }

        return $declarations;
    }

    /**
     * Tells whether the class is an enum declared in this file that uses the static calls.
     *
     * @phpstan-assert-if-true class-string<UnitEnum> $enum
     */
    private function usesStaticCalls(string $enum, string $file): bool
    {
        if (! enum_exists($enum, false)) {
            ($this->warn)("Skipped {$enum}, it cannot be autoloaded.");

            return false;
        }

        return realpath((string) (new ReflectionEnum($enum))->getFileName()) === $file
            && in_array(EnumStaticCalls::class, class_uses_recursive($enum), true);
    }

    /**
     * Tells whether a token opens a statement, so a method or a call named namespace or enum is
     * not taken for a declaration.
     *
     * @param  list<PhpToken>  $tokens
     */
    private static function startsStatement(array $tokens, int $index): bool
    {
        for ($i = $index - 1; $i >= 0; $i--) {
            if (! $tokens[$i]->is([T_WHITESPACE, T_COMMENT, T_DOC_COMMENT])) {
                return $tokens[$i]->is(T_OPEN_TAG) || in_array($tokens[$i]->text, [';', '{', '}', ']'], true);
            }
        }

        return true;
    }

    /**
     * Reads the name that follows a namespace or enum keyword, or an empty string.
     *
     * @param  list<PhpToken>  $tokens
     */
    private static function nextName(array $tokens, int $index): string
    {
        for ($i = $index + 1; $i < count($tokens); $i++) {
            if ($tokens[$i]->is([T_STRING, T_NAME_QUALIFIED])) {
                return $tokens[$i]->text;
            }

            if (! $tokens[$i]->is(T_WHITESPACE)) {
                break;
            }
        }

        return '';
    }
}
