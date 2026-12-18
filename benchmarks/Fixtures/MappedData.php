<?php

namespace Spatie\LaravelData\Benchmarks\Fixtures;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Every property goes through the name mapper on both input and output.
 */
#[MapName(SnakeCaseMapper::class)]
class MappedData extends Data
{
    public function __construct(
        public string $firstName,
        public string $lastName,
        public string $emailAddress,
        public int $numberOfChildren,
        public bool $hasSubscription,
        public ?string $streetAddressLineOne,
        public ?string $streetAddressLineTwo,
        public ?string $postalCodeNumber,
    ) {
    }
}
