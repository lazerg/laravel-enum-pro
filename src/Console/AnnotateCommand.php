<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Lazerg\LaravelEnumPro\EnumStaticCalls;
use PhpToken;
use ReflectionEnum;
use ReflectionNamedType;
use UnitEnum;

/**
 * Writes @method tags for Enum::CASE() calls into each enum's docblock, for IDEs and PHPStan.
 *
 * A case whose name matches a public method (RANDOM and random(), say) gets no tag and a
 * warning, because PHP calls the method instead of __callStatic.
 */
class AnnotateCommand extends Command
{
    /** Matches a PHP identifier, including the non-ASCII bytes PHP allows in names. */
    private const IDENTIFIER = '[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*';

    /** @var string */
    protected $signature = 'enum:annotate
        {--path=* : Folders to scan, app/ by default}
        {--check : List outdated enums and fail, without writing anything}';

    /** @var string */
    protected $description = 'Add @method tags for Enum::CASE() calls to enum docblocks';

    public function handle(Filesystem $files): int
    {
        $check = (bool) $this->option('check');
        $outdated = 0;

        foreach ($this->enumFiles($files) as $file => $enums) {
            $source = $files->get($file);
            $annotated = $source;

            foreach ($enums as $enum) {
                $annotated = $this->annotate($annotated, $enum);
            }

            if ($annotated === $source) {
                continue;
            }

            $outdated++;
            $relative = str_replace($this->laravel->basePath().DIRECTORY_SEPARATOR, '', $file);

            if ($check) {
                $this->error("Outdated: {$relative}");
            } else {
                $files->put($file, $annotated);
                $this->info("Annotated: {$relative}");
            }
        }

        if ($outdated === 0) {
            $this->info('Every enum docblock is up to date.');
        } elseif ($check) {
            $this->line('Run php artisan enum:annotate to update them.');
        }

        return $check && $outdated > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Finds the enums using EnumStaticCalls in the scanned folders, grouped by file.
     *
     * @return array<string, list<class-string<UnitEnum>>>
     */
    private function enumFiles(Filesystem $files): array
    {
        /** @var list<string> $paths */
        $paths = (array) $this->option('path') ?: [app_path()];
        $found = [];

        foreach ($paths as $path) {
            $path = $files->isDirectory($path) ? $path : $this->laravel->basePath($path);

            if (! $files->isDirectory($path)) {
                $this->warn("Skipped {$path}, it is not a folder.");

                continue;
            }

            foreach ($files->allFiles($path) as $file) {
                if ($file->getExtension() !== 'php' || ! str_contains($contents = $file->getContents(), 'enum')) {
                    continue;
                }

                $enums = array_keys($this->declarations(array_values(PhpToken::tokenize($contents))));

                // Autoloading one enum loads the whole file, which declares the others too.
                foreach ($enums as $enum) {
                    enum_exists($enum);
                }

                foreach ($enums as $enum) {
                    if ($this->isAnnotatable($enum, $file->getRealPath())) {
                        $found[$file->getRealPath()][] = $enum;
                    }
                }
            }
        }

        return $found;
    }

    /**
     * Tells whether the class is an enum declared in this file that uses the static calls.
     *
     * @phpstan-assert-if-true class-string<UnitEnum> $enum
     */
    private function isAnnotatable(string $enum, string $file): bool
    {
        if (! enum_exists($enum, false)) {
            $this->warn("Skipped {$enum}, it cannot be autoloaded.");

            return false;
        }

        $reflection = new ReflectionEnum($enum);

        return realpath((string) $reflection->getFileName()) === $file
            && in_array(EnumStaticCalls::class, class_uses_recursive($enum), true);
    }

    /**
     * Returns the source with the enum's docblock carrying one @method tag per callable case.
     *
     * @param  class-string<UnitEnum>  $enum
     */
    private function annotate(string $source, string $enum): string
    {
        $tokens = array_values(PhpToken::tokenize($source));
        $keyword = $this->declarations($tokens)[$enum] ?? null;

        if ($keyword === null) {
            return $source;
        }

        $start = $this->declarationStart($tokens, $keyword);
        $previous = $start - 1;

        while ($previous >= 0 && $tokens[$previous]->is(T_WHITESPACE)) {
            $previous--;
        }

        $docblock = $previous >= 0 && $tokens[$previous]->is(T_DOC_COMMENT) ? $tokens[$previous] : null;
        $eol = str_contains($source, "\r\n") ? "\r\n" : "\n";
        $indent = $this->indentation($source, $tokens[$start]->pos);
        $rebuilt = $this->docblock($docblock?->text, $this->tags($enum), $indent, $eol);

        if ($docblock !== null) {
            return $rebuilt === null
                ? substr_replace($source, '', $docblock->pos, $tokens[$start]->pos - $docblock->pos)
                : substr_replace($source, $rebuilt, $docblock->pos, strlen($docblock->text));
        }

        return $rebuilt === null
            ? $source
            : substr_replace($source, $rebuilt.$eol.$indent, $tokens[$start]->pos, 0);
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
    private function tags(string $enum): array
    {
        $reflection = new ReflectionEnum($enum);
        $type = $reflection->getBackingType();
        $type = $type instanceof ReflectionNamedType ? $type->getName() : 'string';
        $tags = [];

        foreach ($reflection->getCases() as $case) {
            $name = $case->getName();

            if ($reflection->hasMethod($name) && $reflection->getMethod($name)->isPublic()) {
                $this->warn("{$enum}::{$name}() calls a method, not the case. Use {$enum}::{$name}->value instead.");

                continue;
            }

            $tags[$name] = "@method static {$type} {$name}()";
        }

        return $tags;
    }

    /**
     * Rebuilds a docblock, keeping its own lines and replacing the tags this command wrote.
     *
     * A case that already has a hand-written @method tag keeps it and gets no generated one.
     *
     * @param  array<string, string>  $tags
     */
    private function docblock(?string $existing, array $tags, string $indent, string $eol): ?string
    {
        $lines = [];

        if ($existing !== null) {
            $inner = (string) preg_replace(['#^/\*\*#', '#\*/$#'], '', trim($existing));

            foreach (preg_split('/\R/', $inner) ?: [] as $line) {
                $line = rtrim((string) preg_replace('/^\s*\*? ?/', '', $line));

                // Drops the tags this command wrote before, they are rebuilt below.
                if (preg_match('/^@method static (?:int|string) '.self::IDENTIFIER.'\(\)$/', $line)) {
                    continue;
                }

                if (preg_match('/^@method\s+(?:static\s+)?\S+\s+('.self::IDENTIFIER.')\(/', $line, $match)) {
                    unset($tags[$match[1]]);
                }

                $lines[] = $line;
            }
        }

        while ($lines !== [] && $lines[0] === '') {
            array_shift($lines);
        }

        while ($lines !== [] && end($lines) === '') {
            array_pop($lines);
        }

        if ($lines !== [] && $tags !== []) {
            $lines[] = '';
        }

        $lines = [...$lines, ...array_values($tags)];

        if ($lines === []) {
            return null;
        }

        $body = array_map(fn (string $line) => $indent.' *'.($line === '' ? '' : ' '.$line), $lines);

        return '/**'.$eol.implode($eol, $body).$eol.$indent.' */';
    }

    /**
     * Maps each enum the source declares to the position of its enum keyword.
     *
     * @param  list<PhpToken>  $tokens
     * @return array<string, int>
     */
    private function declarations(array $tokens): array
    {
        $namespace = '';
        $declarations = [];

        foreach ($tokens as $index => $token) {
            if (! $token->is([T_NAMESPACE, T_ENUM]) || ! $this->startsStatement($tokens, $index)) {
                continue;
            }

            $name = $this->nextName($tokens, $index);

            if ($token->is(T_NAMESPACE)) {
                $namespace = $name === '' ? '' : $name.'\\';
            } elseif ($name !== '') {
                $declarations[$namespace.$name] = $index;
            }
        }

        return $declarations;
    }

    /**
     * Tells whether a token opens a statement, so a method or a call named namespace or enum is
     * not taken for a declaration.
     *
     * @param  list<PhpToken>  $tokens
     */
    private function startsStatement(array $tokens, int $index): bool
    {
        for ($i = $index - 1; $i >= 0; $i--) {
            if (! $tokens[$i]->is([T_WHITESPACE, T_COMMENT, T_DOC_COMMENT])) {
                return $tokens[$i]->is(T_OPEN_TAG) || in_array($tokens[$i]->text, [';', '{', '}', ']'], true);
            }
        }

        return true;
    }

    /**
     * Finds where a declaration starts, walking back from its keyword over attribute groups.
     *
     * @param  list<PhpToken>  $tokens
     */
    private function declarationStart(array $tokens, int $keyword): int
    {
        $start = $keyword;

        for ($i = $keyword - 1; $i >= 0; $i--) {
            if ($tokens[$i]->is([T_WHITESPACE, T_COMMENT])) {
                continue;
            }

            if ($tokens[$i]->text !== ']') {
                break;
            }

            // Walks to the #[ that opens this attribute group, past nested brackets.
            for ($depth = 0; $i >= 0; $i--) {
                $depth += match (true) {
                    $tokens[$i]->text === ']' => 1,
                    $tokens[$i]->text === '[' || $tokens[$i]->is(T_ATTRIBUTE) => -1,
                    default => 0,
                };

                if ($depth === 0) {
                    break;
                }
            }

            $start = $i;
        }

        return $start;
    }

    /**
     * Reads the name that follows a namespace or enum keyword, or an empty string.
     *
     * @param  list<PhpToken>  $tokens
     */
    private function nextName(array $tokens, int $index): string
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

    /**
     * Returns the spaces or tabs before the given position on its line.
     */
    private function indentation(string $source, int $position): string
    {
        $lineStart = strrpos(substr($source, 0, $position), "\n");
        $lineStart = $lineStart === false ? 0 : $lineStart + 1;

        return (string) preg_replace('/\S.*/', '', substr($source, $lineStart, $position - $lineStart));
    }
}
