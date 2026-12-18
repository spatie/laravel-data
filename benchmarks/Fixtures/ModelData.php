<?php

namespace Spatie\LaravelData\Benchmarks\Fixtures;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

class ModelData extends Data
{
    public function __construct(
        public int $id,
        public string $title,
        public string $slug,
        public string $body,
        public int $views,
        public bool $isActive,
        public array $meta,
        public CarbonImmutable $publishedAt,
        public AuthorData $author,
    ) {
    }
}
