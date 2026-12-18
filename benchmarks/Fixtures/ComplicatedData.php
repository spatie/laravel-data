<?php

namespace Spatie\LaravelData\Benchmarks\Fixtures;

use Carbon\CarbonImmutable;
use DateTime;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\LaravelData\Optional;

/**
 * A realistic "kitchen sink" data object: scalars, an explicit cast, a global
 * cast, a nested data object, a nested data collection and a nested array of
 * data objects.
 */
class ComplicatedData extends Data
{
    public function __construct(
        public $withoutType,
        public int $int,
        public bool $bool,
        public float $float,
        public string $string,
        public array $array,
        public ?int $nullable,
        public int|Optional $undefinable,
        public mixed $mixed,
        #[WithCast(DateTimeInterfaceCast::class, format: 'd-m-Y', type: CarbonImmutable::class)]
        public $explicitCast,
        public DateTime $defaultCast,
        public ?SimpleData $nestedData,
        /** @var \Spatie\LaravelData\Benchmarks\Fixtures\NestedData[] */
        public ?DataCollection $nestedCollection,
        #[DataCollectionOf(NestedData::class)]
        public array $nestedArray,
    ) {
    }
}
