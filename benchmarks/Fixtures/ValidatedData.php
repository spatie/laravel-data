<?php

namespace Spatie\LaravelData\Benchmarks\Fixtures;

use Spatie\LaravelData\Attributes\Validation\Email;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

/**
 * Mixes inferred rules (from types) with attribute rules and nested rule
 * resolution, which is the expensive part of validation.
 */
class ValidatedData extends Data
{
    public function __construct(
        #[Min(2), Max(255)]
        public string $name,
        #[Email]
        public string $email,
        #[Min(0), Max(150)]
        public int $age,
        public bool $subscribed,
        public ?string $website,
        public SimpleData $nested,
        /** @var array<int, \Spatie\LaravelData\Benchmarks\Fixtures\NestedData> */
        public array $children,
    ) {
    }
}
