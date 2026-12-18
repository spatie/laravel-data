<?php

namespace Spatie\LaravelData\Benchmarks;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use PhpBench\Attributes\BeforeMethods;
use PhpBench\Attributes\Groups;
use PhpBench\Attributes\Iterations;
use PhpBench\Attributes\ParamProviders;
use PhpBench\Attributes\Revs;
use PhpBench\Attributes\Subject;
use PhpBench\Attributes\Warmup;
use Spatie\LaravelData\Benchmarks\Fixtures\AuthorData;
use Spatie\LaravelData\Benchmarks\Fixtures\BenchmarkModel;
use Spatie\LaravelData\Benchmarks\Fixtures\ComplicatedData;
use Spatie\LaravelData\Benchmarks\Fixtures\ModelData;
use Spatie\LaravelData\Benchmarks\Fixtures\NestedData;
use Spatie\LaravelData\Benchmarks\Fixtures\ScalarData;
use Spatie\LaravelData\Benchmarks\Fixtures\SimpleData;
use Spatie\LaravelData\Benchmarks\Support\BenchmarkCase;
use Spatie\LaravelData\Benchmarks\Support\Payloads;
use Spatie\LaravelData\DataCollection;

/**
 * Collections at three sizes. Run the same subject at 10, 100 and 1000 items to
 * see whether a change is a constant cost or a per item cost. The 1000 item
 * variants are also where memory differences show up.
 */
#[Warmup(1), Iterations(5), Groups(['suite', 'collection'])]
class CollectionBench extends BenchmarkCase
{
    private array $scalarPayloads;

    private array $complicatedPayloads;

    private DataCollection $scalarCollection;

    private DataCollection $complicatedCollection;

    private EloquentCollection $models;

    public function setUp(array $params): void
    {
        $this->warm(
            ScalarData::class,
            ComplicatedData::class,
            SimpleData::class,
            NestedData::class,
            ModelData::class,
            AuthorData::class,
        );

        $size = $params['size'];

        $this->scalarPayloads = Payloads::times($size, fn () => Payloads::scalarPayload());
        $this->complicatedPayloads = Payloads::times($size, fn () => Payloads::complicatedPayload());

        $this->scalarCollection = new DataCollection(
            ScalarData::class,
            Payloads::times($size, fn () => Payloads::scalarObject())
        );

        $this->complicatedCollection = new DataCollection(
            ComplicatedData::class,
            Payloads::times($size, fn () => Payloads::complicatedObject())
        );

        $this->models = new EloquentCollection(
            Payloads::times($size, fn () => BenchmarkModel::build())
        );
    }

    #[Subject, Revs(50), BeforeMethods('setUp'), ParamProviders('provideSizes')]
    public function createScalarArray(): void
    {
        ScalarData::collect($this->scalarPayloads);
    }

    #[Subject, Revs(20), BeforeMethods('setUp'), ParamProviders('provideSizes')]
    public function createComplicatedArray(): void
    {
        ComplicatedData::collect($this->complicatedPayloads);
    }

    #[Subject, Revs(20), BeforeMethods('setUp'), ParamProviders('provideSizes')]
    public function createComplicatedDataCollection(): void
    {
        ComplicatedData::collect($this->complicatedPayloads, DataCollection::class);
    }

    /**
     * An index endpoint: Eloquent models with a loaded relation.
     */
    #[Subject, Revs(20), BeforeMethods('setUp'), ParamProviders('provideSizes')]
    public function createFromModels(): void
    {
        ModelData::collect($this->models);
    }

    #[Subject, Revs(50), BeforeMethods('setUp'), ParamProviders('provideSizes')]
    public function transformScalarCollection(): void
    {
        $this->scalarCollection->toArray();
    }

    #[Subject, Revs(20), BeforeMethods('setUp'), ParamProviders('provideSizes')]
    public function transformComplicatedDataCollection(): void
    {
        $this->complicatedCollection->toArray();
    }

    public function provideSizes(): iterable
    {
        yield '10' => ['size' => 10];
        yield '100' => ['size' => 100];
        yield '1000' => ['size' => 1000];
    }
}
