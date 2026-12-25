<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use PhpToken;
use UnitEnum;

/**
 * Writes @method tags for Enum::CASE() calls into each enum's docblock, for IDEs and PHPStan.
 *
 * A case whose name matches a public method (RANDOM and random(), say) gets no tag and a
 * warning, because PHP calls the method instead of __callStatic.
 */
class AnnotateCommand extends Command
{
    /** @var string */
    protected $signature = 'enum:annotate
        {--path=* : Folders to scan, app/ by default}
        {--check : List outdated enums and fail, without writing anything}';

    /** @var string */
    protected $description = 'Add @method tags for Enum::CASE() calls to enum docblocks';

    public function handle(Filesystem $files): int
    {
        $check = (bool) $this->option('check');
        $scanner = new EnumScanner($this->laravel, $files, $this->warn(...));
        $outdated = 0;

        /** @var list<string> $folders */
        $folders = (array) $this->option('path') ?: [app_path()];

        foreach ($scanner->scan($folders) as $file => $enums) {
            $source = $files->get($file);
            $annotated = $source;

            foreach ($enums as $enum) {
                $annotated = $this->annotate($annotated, $enum, $scanner);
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
     * Returns the source with the enum's docblock carrying one @method tag per callable case.
     *
     * @param  class-string<UnitEnum>  $enum
     */
    private function annotate(string $source, string $enum, EnumScanner $scanner): string
    {
        $tokens = array_values(PhpToken::tokenize($source));
        $keyword = EnumScanner::declarations($tokens)[$enum] ?? null;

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
        $rebuilt = $this->docblock($docblock?->text, $scanner->tags($enum), $indent, $eol);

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
                if (preg_match('/^@method static (?:int|string) '.EnumScanner::IDENTIFIER.'\(\)$/', $line)) {
                    continue;
                }

                if (preg_match('/^@method\s+(?:static\s+)?\S+\s+('.EnumScanner::IDENTIFIER.')\(/', $line, $match)) {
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
     * Returns the spaces or tabs before the given position on its line.
     */
    private function indentation(string $source, int $position): string
    {
        $lineStart = strrpos(substr($source, 0, $position), "\n");
        $lineStart = $lineStart === false ? 0 : $lineStart + 1;

        return (string) preg_replace('/\S.*/', '', substr($source, $lineStart, $position - $lineStart));
    }
}
