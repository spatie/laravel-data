<?php

namespace Spatie\LaravelData\Benchmarks\Fixtures;

use Spatie\LaravelData\Data;

/**
 * Validating a list of nested data objects. Rules have to be resolved once per
 * item, which is where validation cost explodes in real applications.
 */
class ValidatedCollectionData extends Data
{
    public function __construct(
        /** @var array<int, \Spatie\LaravelData\Benchmarks\Fixtures\ValidatedData> */
        public array $items,
    ) {
    }
}
