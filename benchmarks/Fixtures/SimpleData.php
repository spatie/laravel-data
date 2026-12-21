<?php

namespace Spatie\LaravelData\Benchmarks\Fixtures;

use Spatie\LaravelData\Data;

class SimpleData extends Data
{
    public function __construct(
        public string $string,
    ) {
    }
}
