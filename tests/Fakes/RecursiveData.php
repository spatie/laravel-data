<?php

namespace Spatie\LaravelData\Tests\Fakes;

use Spatie\LaravelData\Data;

class RecursiveData extends Data
{
    public function __construct(
        public string $name,
        public ?RecursiveData $child = null,
    ) {
    }
}
