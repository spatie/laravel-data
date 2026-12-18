<?php

namespace Spatie\LaravelData\Benchmarks;

use PhpBench\Attributes\BeforeMethods;
use PhpBench\Attributes\Groups;
use PhpBench\Attributes\Iterations;
use PhpBench\Attributes\Revs;
use PhpBench\Attributes\Subject;
use PhpBench\Attributes\Warmup;
use Spatie\LaravelData\Benchmarks\Fixtures\ComplicatedData;
use Spatie\LaravelData\Benchmarks\Fixtures\MappedData;
use Spatie\LaravelData\Benchmarks\Fixtures\NestedData;
use Spatie\LaravelData\Benchmarks\Fixtures\ScalarData;
use Spatie\LaravelData\Benchmarks\Fixtures\SimpleData;
use Spatie\LaravelData\Benchmarks\Fixtures\ValidatedData;
use Spatie\LaravelData\Benchmarks\Fixtures\WideData;
use Spatie\LaravelData\Benchmarks\Support\BenchmarkCase;
use Spatie\LaravelData\Benchmarks\Support\Payloads;

/**
 * Cold start cost: reflection, attribute reading, docblock parsing and whatever
 * else an application pays on its first request without a structure cache.
 *
 * Every iteration is a fresh process. `cold()` first creates a throwaway
 * fixture so the package code is already loaded and compiled, then forgets
 * every structure. Without that step about 2ms of class loading would land in
 * every subject and hide the differences between fixtures.
 *
 * These subjects use one revolution per iteration on purpose. PHPBench runs the
 * before methods once per iteration, not once per revolution, so anything
 * higher would measure a warm config instead of a cold one. Never reset inside
 * the measured subject either, or the reset cost becomes part of the result.
 *
 * Single shot measurements are noisy, hence the high iteration count. Treat
 * `analyseEveryFixture` and `firstFromCall` as the headline numbers, since they
 * do the most work per revolution.
 *
 * Every package call in this class goes through
 * {@see \Spatie\LaravelData\Benchmarks\Support\PackageInternals}, which is where
 * the v5 migration happens.
 */
#[Warmup(0), Iterations(30), Revs(1), Groups(['suite', 'structure', 'cold'])]
class StructureBench extends BenchmarkCase
{
    private string $exportedStructure;

    private array $complicatedPayload;

    public function setUpCold(): void
    {
        $this->cold();

        $this->complicatedPayload = Payloads::complicatedPayload();
    }

    #[Subject, BeforeMethods('setUpCold')]
    public function analyseScalarData(): void
    {
        $this->internals->resolveStructureUncached(ScalarData::class);
    }

    #[Subject, BeforeMethods('setUpCold')]
    public function analyseWideData(): void
    {
        $this->internals->resolveStructureUncached(WideData::class);
    }

    #[Subject, BeforeMethods('setUpCold')]
    public function analyseComplicatedData(): void
    {
        $this->internals->resolveStructureUncached(ComplicatedData::class);
    }

    #[Subject, BeforeMethods('setUpCold')]
    public function analyseMappedData(): void
    {
        $this->internals->resolveStructureUncached(MappedData::class);
    }

    #[Subject, BeforeMethods('setUpCold')]
    public function analyseValidatedData(): void
    {
        $this->internals->resolveStructureUncached(ValidatedData::class);
    }

    #[Subject, BeforeMethods('setUpCold')]
    public function analyseEveryFixture(): void
    {
        foreach ([
            ScalarData::class,
            WideData::class,
            ComplicatedData::class,
            MappedData::class,
            ValidatedData::class,
            SimpleData::class,
            NestedData::class,
        ] as $dataClass) {
            $this->internals->resolveStructureUncached($dataClass);
        }
    }

    public function setUpCreationPlan(): void
    {
        $this->cold();

        $this->internals->resolveStructureUncached(ComplicatedData::class);
    }

    /**
     * Only the creation plan: the `DataClass` is already resolved.
     *
     * v5 removes the data pipeline and replaces it with a fixed sequence of
     * actions, so there is no per class plan left to resolve. Delete this
     * subject on the v5 branch rather than letting it report an empty
     * measurement.
     */
    #[Subject, BeforeMethods('setUpCreationPlan')]
    public function creationPlan(): void
    {
        $this->internals->resolveCreationPlan(ComplicatedData::class);
    }

    /**
     * The full cost of the very first `from()` call in a process: class
     * analysis, whatever preparation the version needs, and the creation itself.
     */
    #[Subject, BeforeMethods('setUpCold')]
    public function firstFromCall(): void
    {
        ComplicatedData::from($this->complicatedPayload);
    }

    public function setUpCacheWrite(): void
    {
        $this->cold();
    }

    /**
     * Building the cache artifact for one class. This runs at deploy time, so it
     * is about how long `data:cache` takes over a whole application, not about
     * request latency.
     */
    #[Subject, BeforeMethods('setUpCacheWrite')]
    public function writeCachedStructure(): void
    {
        $this->internals->exportStructure(ComplicatedData::class);
    }

    public function setUpCacheRead(): void
    {
        $this->exportedStructure = $this->internals->exportStructure(ComplicatedData::class);
    }

    /**
     * Reading a cached structure back. In production this runs once per data
     * class per request, so it matters as much as the analysis it replaces.
     */
    #[Subject, Revs(500), Warmup(1), BeforeMethods('setUpCacheRead')]
    public function readCachedStructure(): void
    {
        $this->internals->importStructure($this->exportedStructure);
    }
}
