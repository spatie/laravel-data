<?php

namespace Spatie\LaravelData\Benchmarks;

use PhpBench\Attributes\BeforeMethods;
use PhpBench\Attributes\Groups;
use PhpBench\Attributes\Iterations;
use PhpBench\Attributes\ParamProviders;
use PhpBench\Attributes\Revs;
use PhpBench\Attributes\Subject;
use PhpBench\Attributes\Warmup;
use Spatie\LaravelData\Benchmarks\Fixtures\ComplicatedData;
use Spatie\LaravelData\Benchmarks\Fixtures\DepthData;
use Spatie\LaravelData\Benchmarks\Fixtures\EnumData;
use Spatie\LaravelData\Benchmarks\Fixtures\MappedData;
use Spatie\LaravelData\Benchmarks\Fixtures\NestedData;
use Spatie\LaravelData\Benchmarks\Fixtures\ScalarData;
use Spatie\LaravelData\Benchmarks\Fixtures\SimpleData;
use Spatie\LaravelData\Benchmarks\Fixtures\WideData;
use Spatie\LaravelData\Benchmarks\Support\BenchmarkCase;
use Spatie\LaravelData\Benchmarks\Support\Payloads;

/**
 * Creating a single data object from an array payload.
 *
 * The shapes are deliberately layered so a regression can be located:
 * scalar isolates fixed overhead, wide isolates per property cost,
 * complicated adds casts and nesting, mapped adds the name mapper,
 * enum adds the enum cast and depth shows how nesting scales.
 */
#[Warmup(1), Iterations(5), Groups(['suite', 'creation'])]
class CreationBench extends BenchmarkCase
{
    private array $scalarPayload;

    private array $widePayload;

    private array $complicatedPayload;

    private array $mappedPayload;

    private array $enumPayload;

    private array $depthPayload;

    public function setUp(): void
    {
        $this->warm(
            ScalarData::class,
            WideData::class,
            ComplicatedData::class,
            MappedData::class,
            EnumData::class,
            DepthData::class,
            SimpleData::class,
            NestedData::class,
        );

        $this->scalarPayload = Payloads::scalarPayload();
        $this->widePayload = Payloads::widePayload();
        $this->complicatedPayload = Payloads::complicatedPayload();
        $this->mappedPayload = Payloads::mappedPayload();
        $this->enumPayload = Payloads::enumPayload();
    }

    #[Subject, Revs(10000), BeforeMethods('setUp')]
    public function scalar(): void
    {
        ScalarData::from($this->scalarPayload);
    }

    #[Subject, Revs(5000), BeforeMethods('setUp')]
    public function wide(): void
    {
        WideData::from($this->widePayload);
    }

    #[Subject, Revs(2000), BeforeMethods('setUp')]
    public function complicated(): void
    {
        ComplicatedData::from($this->complicatedPayload);
    }

    #[Subject, Revs(5000), BeforeMethods('setUp')]
    public function mapped(): void
    {
        MappedData::from($this->mappedPayload);
    }

    #[Subject, Revs(5000), BeforeMethods('setUp')]
    public function enum(): void
    {
        EnumData::from($this->enumPayload);
    }

    public function setUpDepth(array $params): void
    {
        $this->warm(DepthData::class);

        $this->depthPayload = DepthData::payload($params['depth']);
    }

    #[Subject, Revs(2000), BeforeMethods('setUpDepth'), ParamProviders('provideDepths')]
    public function depth(): void
    {
        DepthData::from($this->depthPayload);
    }

    public function provideDepths(): iterable
    {
        yield '1' => ['depth' => 1];
        yield '5' => ['depth' => 5];
        yield '25' => ['depth' => 25];
    }
}
