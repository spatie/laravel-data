<?php

namespace Spatie\LaravelData\Support\Validation;

use UnitEnum;

class ValidationContext
{
    public function __construct(
        public mixed $payload,
        public mixed $fullPayload,
        public ValidationPath $path,
        public string|UnitEnum|null $scenario = null,
    ) {
    }
}
