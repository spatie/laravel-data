<?php

namespace Spatie\LaravelData\Benchmarks\Fixtures;

use Spatie\LaravelData\Data;

/**
 * The cheapest possible data object: only builtin scalars, no casts,
 * no transformers, no nesting. Use it to measure the fixed overhead the
 * package adds on top of a plain PHP object.
 */
class ScalarData extends Data
{
    public function __construct(
        public int $int,
        public string $string,
        public bool $bool,
        public float $float,
    ) {
    }
}
