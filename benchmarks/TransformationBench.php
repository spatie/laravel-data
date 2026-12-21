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
 * Turning an existing data object back into an array or a JSON string.
 *
 * `all()` skips value transformers (dates, enums) and leaves nested data
 * objects as objects. Partials, lazy properties and name mapping still run.
 * The gap between `complicatedAll` and `complicatedToArray` is the price of the
 * transformers plus transforming every nested object.
 */
#[Warmup(1), Iterations(5), Groups(['suite', 'transformation'])]
class TransformationBench extends BenchmarkCase
{
    private ScalarData $scalar;

    private WideData $wide;

    private ComplicatedData $complicated;

    private MappedData $mapped;

    private EnumData $enum;

    private DepthData $depth;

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

        $this->scalar = Payloads::scalarObject();
        $this->wide = Payloads::wideObject();
        $this->complicated = Payloads::complicatedObject();
        $this->mapped = MappedData::from(Payloads::mappedPayload());
        $this->enum = EnumData::from(Payloads::enumPayload());
    }

    #[Subject, Revs(10000), BeforeMethods('setUp')]
    public function scalarToArray(): void
    {
        $this->scalar->toArray();
    }

    #[Subject, Revs(5000), BeforeMethods('setUp')]
    public function wideToArray(): void
    {
        $this->wide->toArray();
    }

    #[Subject, Revs(2000), BeforeMethods('setUp')]
    public function complicatedAll(): void
    {
        $this->complicated->all();
    }

    #[Subject, Revs(2000), BeforeMethods('setUp')]
    public function complicatedToArray(): void
    {
        $this->complicated->toArray();
    }

    #[Subject, Revs(2000), BeforeMethods('setUp')]
    public function complicatedToJson(): void
    {
        $this->complicated->toJson();
    }

    #[Subject, Revs(5000), BeforeMethods('setUp')]
    public function mappedToArray(): void
    {
        $this->mapped->toArray();
    }

    #[Subject, Revs(5000), BeforeMethods('setUp')]
    public function enumToArray(): void
    {
        $this->enum->toArray();
    }

    public function setUpDepth(array $params): void
    {
        $this->warm(DepthData::class);

        $this->depth = DepthData::build($params['depth']);
    }

    #[Subject, Revs(2000), BeforeMethods('setUpDepth'), ParamProviders('provideDepths')]
    public function depthToArray(): void
    {
        $this->depth->toArray();
    }

    public function provideDepths(): iterable
    {
        yield '1' => ['depth' => 1];
        yield '5' => ['depth' => 5];
        yield '25' => ['depth' => 25];
    }
}
