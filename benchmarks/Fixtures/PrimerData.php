<?php

namespace Spatie\LaravelData\Benchmarks\Fixtures;

use Carbon\CarbonImmutable;
use DateTime;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Email;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Optional;

/**
 * Never measured. The cold subjects create this once before they forget every
 * structure, so PHP has already loaded and compiled the package code that
 * analysis and creation need. What is left to measure is the analysis itself.
 *
 * It uses every feature the measured fixtures use (casts, docblocks, mapping,
 * validation attributes, enums, nesting), with its own nested class, so no
 * per class memo is shared with a measured fixture.
 */
#[MapName(SnakeCaseMapper::class)]
class PrimerData extends Data
{
    public function __construct(
        public $withoutType,
        #[Min(0), Max(100)]
        public int $int,
        public bool $bool,
        public float $float,
        #[Email]
        public string $email,
        public array $array,
        public ?int $nullable,
        public int|Optional $undefinable,
        public mixed $mixed,
        #[WithCast(DateTimeInterfaceCast::class, format: 'd-m-Y', type: CarbonImmutable::class)]
        public $explicitCast,
        public DateTime $defaultCast,
        public Status $status,
        public PrimerNestedData $nested,
        /** @var \Spatie\LaravelData\Benchmarks\Fixtures\PrimerNestedData[] */
        public DataCollection $nestedCollection,
        #[DataCollectionOf(PrimerNestedData::class)]
        public array $nestedArray,
    ) {
    }

    public static function payload(): array
    {
        return [
            'without_type' => 1,
            'int' => 1,
            'bool' => true,
            'float' => 1.5,
            'email' => 'primer@example.com',
            'array' => [1],
            'nullable' => null,
            'mixed' => 1,
            'explicit_cast' => '16-06-1994',
            'default_cast' => '1994-05-16T12:00:00+01:00',
            'status' => 'draft',
            'nested' => ['value' => 'a'],
            'nested_collection' => [['value' => 'b']],
            'nested_array' => [['value' => 'c']],
        ];
    }
}
