<?php

namespace Spatie\LaravelData\Benchmarks;

use PhpBench\Attributes\BeforeMethods;
use PhpBench\Attributes\Groups;
use PhpBench\Attributes\Iterations;
use PhpBench\Attributes\Revs;
use PhpBench\Attributes\Subject;
use PhpBench\Attributes\Warmup;
use Spatie\LaravelData\Benchmarks\Fixtures\ComplicatedData;
use Spatie\LaravelData\Benchmarks\Fixtures\LazyData;
use Spatie\LaravelData\Benchmarks\Fixtures\NestedData;
use Spatie\LaravelData\Benchmarks\Fixtures\SimpleData;
use Spatie\LaravelData\Benchmarks\Support\BenchmarkCase;
use Spatie\LaravelData\Benchmarks\Support\Payloads;
use Spatie\LaravelData\Support\Transformation\TransformationContextFactory;

/**
 * The partials system: lazy properties, includes, only/except and wrapping.
 *
 * Every subject has a floor to compare against:
 * - `lazyIncludeAll` against `lazyResolved`, the same values without lazy
 *   wrappers. The gap is the cost of resolving lazies and matching partials.
 * - `only`, `except` and `wrapped` against
 *   `TransformationBench::complicatedToArray`, the same object without them.
 */
#[Warmup(1), Iterations(5), Groups(['suite', 'partials'])]
class PartialsBench extends BenchmarkCase
{
    private LazyData $lazy;

    private LazyData $resolved;

    private ComplicatedData $complicated;

    public function setUp(): void
    {
        $this->warm(
            LazyData::class,
            ComplicatedData::class,
            SimpleData::class,
            NestedData::class,
        );

        $this->lazy = LazyData::build();
        $this->resolved = LazyData::buildResolved();
        $this->complicated = Payloads::complicatedObject();
    }

    #[Subject, Revs(5000), BeforeMethods('setUp')]
    public function lazyUntouched(): void
    {
        $this->lazy->toArray();
    }

    #[Subject, Revs(1000), BeforeMethods('setUp')]
    public function lazyResolved(): void
    {
        $this->resolved->toArray();
    }

    #[Subject, Revs(2000), BeforeMethods('setUp')]
    public function lazyIncludeOne(): void
    {
        $this->lazy->include('description')->toArray();
    }

    #[Subject, Revs(1000), BeforeMethods('setUp')]
    public function lazyIncludeNested(): void
    {
        $this->lazy->include('nested', 'children.simple.string')->toArray();
    }

    #[Subject, Revs(1000), BeforeMethods('setUp')]
    public function lazyIncludeAll(): void
    {
        $this->lazy->include('*')->toArray();
    }

    #[Subject, Revs(2000), BeforeMethods('setUp')]
    public function only(): void
    {
        $this->complicated->only('int', 'string', 'nestedData.string')->toArray();
    }

    #[Subject, Revs(2000), BeforeMethods('setUp')]
    public function except(): void
    {
        $this->complicated->except('nestedCollection', 'nestedArray')->toArray();
    }

    #[Subject, Revs(2000), BeforeMethods('setUp')]
    public function wrapped(): void
    {
        $this->complicated->wrap('data')->transform(
            TransformationContextFactory::create()->withWrapping()
        );
    }
}
