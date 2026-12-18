<?php

namespace Spatie\LaravelData\Benchmarks\Fixtures;

use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;

/**
 * A typical API resource: built from a model through a magic `fromModel()`
 * method, with a relation that is only included when it was loaded and asked
 * for, and a computed property.
 */
class PostData extends Data
{
    #[Computed]
    public string $excerpt;

    public function __construct(
        public int $id,
        public string $title,
        public string $slug,
        public string $body,
        #[MapOutputName('is_active')]
        public bool $isActive,
        public Lazy|AuthorData $author,
    ) {
        $this->excerpt = substr($body, 0, 10);
    }

    public static function fromModel(BenchmarkModel $model): self
    {
        return new self(
            $model->id,
            $model->title,
            $model->slug,
            $model->body,
            $model->is_active,
            Lazy::whenLoaded('author', $model, fn () => AuthorData::from($model->author)),
        );
    }

    public static function allowedRequestIncludes(): ?array
    {
        return null;
    }
}
