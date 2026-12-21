<?php

namespace Spatie\LaravelData\Benchmarks;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use PhpBench\Attributes\BeforeMethods;
use PhpBench\Attributes\Groups;
use PhpBench\Attributes\Iterations;
use PhpBench\Attributes\Revs;
use PhpBench\Attributes\Subject;
use PhpBench\Attributes\Warmup;
use Spatie\LaravelData\Benchmarks\Fixtures\AuthorData;
use Spatie\LaravelData\Benchmarks\Fixtures\BenchmarkModel;
use Spatie\LaravelData\Benchmarks\Fixtures\LazyData;
use Spatie\LaravelData\Benchmarks\Fixtures\NestedData;
use Spatie\LaravelData\Benchmarks\Fixtures\PostData;
use Spatie\LaravelData\Benchmarks\Fixtures\SimpleData;
use Spatie\LaravelData\Benchmarks\Support\BenchmarkCase;
use Spatie\LaravelData\Benchmarks\Support\Payloads;
use Spatie\LaravelData\PaginatedDataCollection;

/**
 * What a controller does end to end: build data from models, resolve
 * `?include=` from the query string and turn the result into a JSON response.
 *
 * This is the only place `allowedRequestIncludes()` is read, and the only place
 * wrapping really happens, so these subjects catch regressions in code that
 * `toArray()` never touches.
 */
#[Warmup(1), Iterations(5), Groups(['suite', 'response'])]
class ResponseBench extends BenchmarkCase
{
    private BenchmarkModel $model;

    private LengthAwarePaginator $paginator;

    private LazyData $lazy;

    private Request $postRequest;

    private Request $lazyRequest;

    public function setUp(): void
    {
        $this->warm(
            PostData::class,
            AuthorData::class,
            LazyData::class,
            SimpleData::class,
            NestedData::class,
        );

        $this->model = BenchmarkModel::build();

        $this->paginator = new LengthAwarePaginator(
            new EloquentCollection(Payloads::times(25, fn () => BenchmarkModel::build())),
            total: 250,
            perPage: 25,
            currentPage: 2,
            options: ['path' => 'https://example.com/posts'],
        );

        $this->lazy = LazyData::build();

        $this->postRequest = Request::create('/posts', 'GET', ['include' => 'author']);
        $this->lazyRequest = Request::create('/lazy', 'GET', ['include' => 'description,nested,children']);
    }

    /**
     * A show endpoint: one model through a magic `fromModel()` method, the
     * loaded relation included from the query string.
     */
    #[Subject, Revs(2000), BeforeMethods('setUp')]
    public function show(): void
    {
        PostData::from($this->model)->toResponse($this->postRequest);
    }

    /**
     * An index endpoint: 25 models from a paginator, with pagination meta and
     * links in the response.
     */
    #[Subject, Revs(200), BeforeMethods('setUp')]
    public function index(): void
    {
        PostData::collect($this->paginator, PaginatedDataCollection::class)->toResponse($this->postRequest);
    }

    /**
     * Lazy properties resolved from `?include=` instead of `include()`.
     * Compare against `PartialsBench::lazyIncludeAll`.
     */
    #[Subject, Revs(1000), BeforeMethods('setUp')]
    public function lazyIncludeFromQuery(): void
    {
        $this->lazy->toResponse($this->lazyRequest);
    }
}
