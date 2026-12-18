<?php

namespace Spatie\LaravelData\Benchmarks;

use Illuminate\Http\Request;
use PhpBench\Attributes\BeforeMethods;
use PhpBench\Attributes\Groups;
use PhpBench\Attributes\Iterations;
use PhpBench\Attributes\Revs;
use PhpBench\Attributes\Subject;
use PhpBench\Attributes\Warmup;
use Spatie\LaravelData\Benchmarks\Fixtures\AuthorData;
use Spatie\LaravelData\Benchmarks\Fixtures\BenchmarkModel;
use Spatie\LaravelData\Benchmarks\Fixtures\ModelData;
use Spatie\LaravelData\Benchmarks\Support\BenchmarkCase;
use Spatie\LaravelData\Benchmarks\Support\Payloads;

/**
 * The same target data object built from every supported input type.
 *
 * Comparing these against each other shows what a normalizer costs on top of
 * the plain array path.
 *
 * A request is validated by default (`validation_strategy` is `only_requests`),
 * which costs far more than the normalizer. `fromRequest` turns validation off
 * so it stays comparable, `fromRequestValidated` is what an application pays.
 */
#[Warmup(1), Iterations(5), Groups(['suite', 'normalizers'])]
class NormalizerBench extends BenchmarkCase
{
    private array $arrayPayload;

    private string $jsonPayload;

    private object $objectPayload;

    private BenchmarkModel $model;

    private Request $request;

    public function setUp(): void
    {
        $this->warm(ModelData::class, AuthorData::class);

        $this->arrayPayload = Payloads::modelPayload();
        $this->jsonPayload = json_encode($this->arrayPayload);
        $this->objectPayload = (object) [
            ...$this->arrayPayload,
            'author' => (object) $this->arrayPayload['author'],
        ];
        $this->model = BenchmarkModel::build();
        $this->request = Request::create('/', 'POST', $this->arrayPayload);
    }

    #[Subject, Revs(5000), BeforeMethods('setUp')]
    public function fromArray(): void
    {
        ModelData::from($this->arrayPayload);
    }

    #[Subject, Revs(5000), BeforeMethods('setUp')]
    public function fromJson(): void
    {
        ModelData::from($this->jsonPayload);
    }

    #[Subject, Revs(5000), BeforeMethods('setUp')]
    public function fromObject(): void
    {
        ModelData::from($this->objectPayload);
    }

    #[Subject, Revs(2000), BeforeMethods('setUp')]
    public function fromModel(): void
    {
        ModelData::from($this->model);
    }

    #[Subject, Revs(5000), BeforeMethods('setUp')]
    public function fromRequest(): void
    {
        ModelData::factory()->withoutValidation()->from($this->request);
    }

    #[Subject, Revs(1000), BeforeMethods('setUp')]
    public function fromRequestValidated(): void
    {
        ModelData::from($this->request);
    }
}
