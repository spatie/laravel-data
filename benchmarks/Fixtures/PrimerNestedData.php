<?php

namespace Spatie\LaravelData\Benchmarks\Fixtures;

use Spatie\LaravelData\Data;

class PrimerNestedData extends Data
{
    public function __construct(
        public string $value,
    ) {
    }
}
