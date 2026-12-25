<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro\Benchmarks;

use Generator;
use Illuminate\Support\Collection;
use Lazerg\LaravelEnumPro\Benchmarks\Fixtures\IntEnum100;
use Lazerg\LaravelEnumPro\Benchmarks\Fixtures\IntEnum25;
use Lazerg\LaravelEnumPro\Benchmarks\Fixtures\IntEnum5;
use Lazerg\LaravelEnumPro\Benchmarks\Fixtures\StringEnum25;
use PhpBench\Attributes as Bench;
use UnitEnum;

/**
 * Calls every public method of the package the way an application does.
 *
 * The benchmark workflow runs this class on a pull request's base and head and reports
 * the difference, so a change to src/ shows its cost before merging. Add a subject for
 * each new public method.
 */
#[Bench\Groups(['api'])]
#[Bench\ParamProviders('provideEnums')]
#[Bench\BeforeMethods('setUp')]
#[Bench\Revs(1000)]
#[Bench\Iterations(5)]
#[Bench\Warmup(1)]
#[Bench\OutputTimeUnit('microseconds', 3)]
final class PublicApiBench
{
    /** @var class-string<UnitEnum> */
    private string $enum;

    /** Holds the last case, the worst case for anything that scans cases(). */
    private UnitEnum $case;

    /** @return Generator<string, array{enum: class-string<UnitEnum>, size: int}> */
    public function provideEnums(): Generator
    {
        yield 'int, 5 cases' => ['enum' => IntEnum5::class, 'size' => 5];
        yield 'int, 25 cases' => ['enum' => IntEnum25::class, 'size' => 25];
        yield 'int, 100 cases' => ['enum' => IntEnum100::class, 'size' => 100];
        yield 'string, 25 cases' => ['enum' => StringEnum25::class, 'size' => 25];
    }

    public function setUp(array $params): void
    {
        $this->enum = $params['enum'];
        $this->case = constant("{$params['enum']}::CASE_NUMBER_{$params['size']}");
    }

    public function benchNames(): Collection
    {
        return $this->enum::names();
    }

    public function benchNamesToArray(): array
    {
        return $this->enum::namesToArray();
    }

    public function benchNamesToString(): string
    {
        return $this->enum::namesToString();
    }

    public function benchNameOf(): ?string
    {
        return $this->enum::nameOf($this->case->value);
    }

    public function benchValues(): Collection
    {
        return $this->enum::values();
    }

    public function benchValuesToArray(): array
    {
        return $this->enum::valuesToArray();
    }

    public function benchValuesToString(): string
    {
        return $this->enum::valuesToString();
    }

    /** Passes the name the way a person types it, like "case number 25". */
    public function benchValueOf(): int|string|null
    {
        return $this->enum::valueOf(strtolower(str_replace('_', ' ', $this->case->name)));
    }

    public function benchOptions(): Collection
    {
        return $this->enum::options();
    }

    public function benchOptionsToArray(): array
    {
        return $this->enum::optionsToArray();
    }

    public function benchGetOption(): ?string
    {
        return $this->enum::getOption($this->case->value);
    }

    public function benchGetOptions(): array
    {
        return $this->enum::getOptions([$this->enum::cases()[0]->value, $this->case->value]);
    }

    public function benchSelections(): Collection
    {
        return $this->enum::selections();
    }

    public function benchSelectionsToArray(): array
    {
        return $this->enum::selectionsToArray();
    }

    public function benchRandom(): Collection
    {
        return $this->enum::random(3);
    }

    public function benchRandomArray(): array
    {
        return $this->enum::randomArray(3);
    }

    public function benchRandomFirst(): int|string
    {
        return $this->enum::randomFirst();
    }

    public function benchLabel(): string
    {
        return $this->case->label();
    }

    public function benchFromName(): UnitEnum
    {
        return $this->enum::fromName($this->case->name);
    }

    public function benchTryFromName(): ?UnitEnum
    {
        return $this->enum::tryFromName($this->case->name);
    }

    public function benchHasName(): bool
    {
        return $this->enum::hasName($this->case->name);
    }

    public function benchHasValue(): bool
    {
        return $this->enum::hasValue($this->case->value);
    }

    public function benchCoerce(): ?UnitEnum
    {
        return $this->enum::coerce((string) $this->case->value);
    }

    public function benchIs(): bool
    {
        return $this->case->is($this->case->value);
    }

    public function benchIsIn(): bool
    {
        return $this->case->isIn([$this->enum::cases()[0], $this->case->value]);
    }

    /** Calls Enum::CASE() through __callStatic. */
    public function benchCallStatic(): int|string
    {
        return $this->enum::{$this->case->name}();
    }

    /** Invokes the case object itself. */
    public function benchInvoke(): int|string
    {
        return ($this->case)();
    }
}
