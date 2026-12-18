<?php

namespace Spatie\LaravelData\Benchmarks;

use PhpBench\Attributes\BeforeMethods;
use PhpBench\Attributes\Groups;
use PhpBench\Attributes\Iterations;
use PhpBench\Attributes\Revs;
use PhpBench\Attributes\Subject;
use PhpBench\Attributes\Warmup;
use Spatie\LaravelData\Benchmarks\Fixtures\ComplicatedData;
use Spatie\LaravelData\Benchmarks\Fixtures\NestedData;
use Spatie\LaravelData\Benchmarks\Fixtures\SimpleData;
use Spatie\LaravelData\Benchmarks\Fixtures\ValidatedData;
use Spatie\LaravelData\Benchmarks\Support\BenchmarkCase;
use Spatie\LaravelData\Benchmarks\Support\Payloads;
use Spatie\LaravelData\DataCollection;

/**
 * Targets for `composer profile`, which runs these under Xdebug and writes
 * cachegrind files.
 *
 * Keep this class small. Profiling is a hundred times slower than a normal run,
 * so only the five paths worth staring at in a profiler live here. The warmup
 * revolution keeps one time setup (pipeline, validator, class loading) out of
 * the profile.
 */
#[Warmup(1), Iterations(1), Groups(['profile'])]
class ProfileBench extends BenchmarkCase
{
    private array $objectPayload;

    private array $collectionPayload;

    private ComplicatedData $object;

    private DataCollection $collection;

    private array $validationPayload;

    public function setUp(): void
    {
        $this->warm(
            ComplicatedData::class,
            SimpleData::class,
            NestedData::class,
            ValidatedData::class,
        );

        $this->objectPayload = Payloads::complicatedPayload();
        $this->collectionPayload = Payloads::times(15, fn () => Payloads::complicatedPayload());
        $this->validationPayload = Payloads::validationPayload();

        $this->object = Payloads::complicatedObject();
        $this->collection = new DataCollection(
            ComplicatedData::class,
            Payloads::times(15, fn () => Payloads::complicatedObject())
        );
    }

    #[Subject, Revs(500), BeforeMethods('setUp')]
    public function objectCreation(): void
    {
        ComplicatedData::from($this->objectPayload);
    }

    #[Subject, Revs(100), BeforeMethods('setUp')]
    public function collectionCreation(): void
    {
        ComplicatedData::collect($this->collectionPayload, DataCollection::class);
    }

    #[Subject, Revs(500), BeforeMethods('setUp')]
    public function objectTransformation(): void
    {
        $this->object->toArray();
    }

    #[Subject, Revs(100), BeforeMethods('setUp')]
    public function collectionTransformation(): void
    {
        $this->collection->toArray();
    }

    #[Subject, Revs(100), BeforeMethods('setUp')]
    public function validation(): void
    {
        ValidatedData::validateAndCreate($this->validationPayload);
    }
}
