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
 * variants are also where memory differences show up, which is why every
 * subject only builds the fixture it uses.
 */
#[Warmup(1), Iterations(5), Groups(['suite', 'collection'])]
class CollectionBench extends BenchmarkCase
{
    private array $scalarPayloads;

    private array $complicatedPayloads;

    private DataCollection $scalarCollection;

    private DataCollection $complicatedCollection;

    private EloquentCollection $models;

    public function setUpScalarPayloads(array $params): void
    {
        $this->warm(ScalarData::class);

        $this->scalarPayloads = Payloads::times($params['size'], fn () => Payloads::scalarPayload());
    }

    public function setUpComplicatedPayloads(array $params): void
    {
        $this->warm(ComplicatedData::class, SimpleData::class, NestedData::class);

        $this->complicatedPayloads = Payloads::times($params['size'], fn () => Payloads::complicatedPayload());
    }

    public function setUpModels(array $params): void
    {
        $this->warm(ModelData::class, AuthorData::class);

        $this->models = new EloquentCollection(
            Payloads::times($params['size'], fn () => BenchmarkModel::build())
        );
    }

    public function setUpScalarCollection(array $params): void
    {
        $this->warm(ScalarData::class);

        $this->scalarCollection = new DataCollection(
            ScalarData::class,
            Payloads::times($params['size'], fn () => Payloads::scalarObject())
        );
    }

    public function setUpComplicatedCollection(array $params): void
    {
        $this->warm(ComplicatedData::class, SimpleData::class, NestedData::class);

        $this->complicatedCollection = new DataCollection(
            ComplicatedData::class,
            Payloads::times($params['size'], fn () => Payloads::complicatedObject())
        );
    }

    #[Subject, Revs(50), BeforeMethods('setUpScalarPayloads'), ParamProviders('provideSizes')]
    public function createScalarArray(): void
    {
        ScalarData::collect($this->scalarPayloads);
    }

    #[Subject, Revs(20), BeforeMethods('setUpComplicatedPayloads'), ParamProviders('provideSizes')]
    public function createComplicatedArray(): void
    {
        ComplicatedData::collect($this->complicatedPayloads);
    }

    #[Subject, Revs(20), BeforeMethods('setUpComplicatedPayloads'), ParamProviders('provideSizes')]
    public function createComplicatedDataCollection(): void
    {
        ComplicatedData::collect($this->complicatedPayloads, DataCollection::class);
    }

    /**
     * An index endpoint: Eloquent models with a loaded relation.
     */
    #[Subject, Revs(20), BeforeMethods('setUpModels'), ParamProviders('provideSizes')]
    public function createFromModels(): void
    {
        ModelData::collect($this->models);
    }

    #[Subject, Revs(50), BeforeMethods('setUpScalarCollection'), ParamProviders('provideSizes')]
    public function transformScalarCollection(): void
    {
        $this->scalarCollection->toArray();
    }

    #[Subject, Revs(20), BeforeMethods('setUpComplicatedCollection'), ParamProviders('provideSizes')]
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
