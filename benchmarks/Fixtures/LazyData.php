<?php

namespace Spatie\LaravelData\Benchmarks\Fixtures;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;

/**
 * Exercises the partials system: every property except the name is lazy, so
 * transforming this object costs almost nothing until includes are applied.
 */
class LazyData extends Data
{
    public function __construct(
        public string $name,
        public Lazy|string $description,
        public Lazy|SimpleData $nested,
        /** @var array<int, \Spatie\LaravelData\Benchmarks\Fixtures\NestedData> */
        public Lazy|array $children,
    ) {
    }

    /**
     * Allow every include from the query string, so `toResponse()` with
     * `?include=` has something to resolve.
     */
    public static function allowedRequestIncludes(): ?array
    {
        return null;
    }

    /**
     * The same values without any lazy wrapper. Transforming this is what
     * `include('*')` would cost if the partials system were free.
     */
    public static function buildResolved(): self
    {
        return new self(
            'name',
            'description',
            new SimpleData('nested'),
            [
                new NestedData(new SimpleData('one')),
                new NestedData(new SimpleData('two')),
                new NestedData(new SimpleData('three')),
            ],
        );
    }

    public static function build(): self
    {
        return new self(
            'name',
            Lazy::create(fn () => 'description'),
            Lazy::create(fn () => new SimpleData('nested')),
            Lazy::create(fn () => [
                new NestedData(new SimpleData('one')),
                new NestedData(new SimpleData('two')),
                new NestedData(new SimpleData('three')),
            ]),
        );
    }
}
