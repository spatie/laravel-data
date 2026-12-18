<?php

namespace Spatie\LaravelData\Benchmarks\Support;

use ReflectionClass;
use Spatie\LaravelData\Support\Annotations\CollectionAnnotationReader;
use Spatie\LaravelData\Support\DataClass;
use Spatie\LaravelData\Support\DataConfig;
use Spatie\LaravelData\Support\Factories\DataClassFactory;
use Spatie\LaravelData\Support\Factories\DataReturnTypeFactory;
use Spatie\LaravelData\Support\Types\Storage\AcceptedTypesStorage;

/**
 * Every package internal the benchmarks touch, in one place.
 *
 * The v5 creation redesign removes or replaces most of these: the data pipeline
 * goes away, `prepareForCache()` goes away with `LazyDataStructureProperty`, and
 * the serialize based `DataStructureCache` is replaced by generated PHP classes.
 * Keeping the calls behind one seam means a v5 branch edits this file instead of
 * every benchmark class. The compare script keeps each ref's own copy of this
 * file, so v4 and v5 stay comparable for every subject whose meaning did not
 * change.
 *
 * Each method below documents what it becomes in v5.
 */
class PackageInternals
{
    public function __construct(
        protected DataConfig $dataConfig,
        protected DataClassFactory $dataClassFactory,
    ) {
    }

    public static function create(): self
    {
        return new self(
            app(DataConfig::class),
            app(DataClassFactory::class),
        );
    }

    /**
     * Resolve a data class and everything derived from it, so a warm subject
     * does not pay for class analysis. Other one time work (the resolved
     * pipeline, the validator, loading classes) still happens on the first
     * call, which is why every warm subject also runs one warmup revolution.
     *
     * v5: drop the `prepareForCache()` call. `LazyDataStructureProperty` is
     * removed and the reflection path computes the derived fields eagerly, so
     * `getDataClass()` on its own leaves nothing lazy behind.
     */
    public function resolveStructure(string $dataClass): void
    {
        $this->dataConfig->getDataClass($dataClass)->prepareForCache();
    }

    /**
     * Forget every resolved structure and every static memo filled during
     * analysis, putting the process back in a cold state. Loaded and compiled
     * PHP code stays, which is what a production worker with opcache has too.
     *
     * Only ever call this from a `BeforeMethods` hook, never inside a measured
     * subject, or the reset cost becomes part of the result.
     *
     * v5: `DataConfig` is built from config at boot and is no longer cached, but
     * it still memoizes resolved data classes. Confirm `reset()` survives, and
     * check the static memos below still exist.
     */
    public function forgetStructures(): void
    {
        $this->dataConfig->reset();

        AcceptedTypesStorage::$acceptedTypes = [];
        AcceptedTypesStorage::$acceptedKinds = [];
        DataReturnTypeFactory::$store = [];

        (fn () => static::$cache = [])->bindTo(null, CollectionAnnotationReader::class)();
    }

    /**
     * Analyse one class through reflection, bypassing the memo.
     */
    public function buildStructure(string $dataClass): DataClass
    {
        return $this->dataClassFactory->build(new ReflectionClass($dataClass));
    }

    /**
     * Resolve a class through the normal path, honouring the memo. This is what
     * an application hits on a cold boot without a structure cache.
     */
    public function resolveStructureUncached(string $dataClass): void
    {
        $this->dataConfig->getDataClass($dataClass);
    }

    /**
     * The per class work that happens once before the first creation, on top of
     * building the `DataClass` itself. Resolve the `DataClass` first if you
     * only want to measure this part.
     *
     * v4: resolving the `DataPipeline` into a `ResolvedDataPipeline`.
     * v5: the creation flow is a fixed sequence of action classes with nothing
     * to resolve per class. This becomes a no-op and `StructureBench::creationPlan`
     * should be deleted rather than left reporting an empty measurement.
     */
    public function resolveCreationPlan(string $dataClass): void
    {
        $this->dataConfig->getResolvedDataPipeline($dataClass);
    }

    /**
     * Produce the cache artifact for one data class, and return a handle that
     * `importStructure()` can read back.
     *
     * v4: prepare the `DataClass` and serialize it for the cache store. The
     * handle is the serialized string.
     * v5: generate the PHP source for one `Spatie\LaravelData\Generated` class
     * and write it to `bootstrap/cache/data/`. The handle is the generated class
     * name.
     */
    public function exportStructure(string $dataClass): string
    {
        $structure = $this->buildStructure($dataClass);

        $structure->prepareForCache();

        return serialize($structure);
    }

    /**
     * Read one cached structure back. In production this runs once per data
     * class per request, so it matters as much as the analysis it replaces.
     *
     * v4: unserialize the stored string.
     * v5: call `::get()` on the generated class named by the handle. Add a
     * second subject once `opcache.preload` is wired up, since eliminating the
     * compile and autoload cost is the point of the generated file design.
     */
    public function importStructure(string $handle): DataClass
    {
        return unserialize($handle);
    }
}
