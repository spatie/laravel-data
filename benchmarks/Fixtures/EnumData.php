<?php

namespace Spatie\LaravelData\Benchmarks\Fixtures;

use Spatie\LaravelData\Data;

class EnumData extends Data
{
    public function __construct(
        public Status $first,
        public Status $second,
        public ?Status $nullable,
    ) {
    }
}
