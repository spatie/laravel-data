<?php

namespace Spatie\LaravelData\Benchmarks\Support;

use Orchestra\Testbench\Concerns\CreatesApplication;
use Spatie\LaravelData\Benchmarks\Fixtures\PrimerData;
use Spatie\LaravelData\LaravelDataServiceProvider;

/**
 * Boots a Laravel application once per benchmark process.
 *
 * PHPBench runs every iteration in its own process, so the application boot
 * cost lands outside the measured region and does not pollute the results.
 *
 * Benchmark classes never touch package internals directly. Everything that the
 * v5 creation redesign changes goes through {@see PackageInternals}.
 */
abstract class BenchmarkCase
{
    use CreatesApplication;

    protected PackageInternals $internals;

    public function __construct()
    {
        $this->createApplication();

        $this->internals = PackageInternals::create();
    }

    protected function getPackageProviders($app)
    {
        return [
            LaravelDataServiceProvider::class,
        ];
    }

    /**
     * Resolve the structures of the given data classes so a subject does not
     * pay for class analysis. Pair it with `Warmup(1)` for the rest of the one
     * time work.
     *
     * @param  class-string  ...$dataClasses
     */
    protected function warm(string ...$dataClasses): void
    {
        foreach ($dataClasses as $dataClass) {
            $this->internals->resolveStructure($dataClass);
        }
    }

    /**
     * Put the process in the state of a production worker that has not seen
     * any data class yet: package code loaded, no structure resolved.
     *
     * Every PHPBench iteration is a fresh process, so without the primer the
     * first measured call would mostly pay for autoloading and compiling the
     * package itself (about 2ms) instead of analysing the class.
     *
     * Call this from a `BeforeMethods` hook, never inside a measured subject.
     */
    protected function cold(): void
    {
        PrimerData::from(PrimerData::payload());

        $this->internals->forgetStructures();
    }
}
