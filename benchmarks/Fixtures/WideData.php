<?php

namespace Spatie\LaravelData\Benchmarks\Fixtures;

use Spatie\LaravelData\Data;

/**
 * Thirty plain properties. Isolates per-property overhead from per-object
 * overhead: compare against ScalarData to see how the package scales with
 * property count.
 */
class WideData extends Data
{
    public function __construct(
        public string $one,
        public string $two,
        public string $three,
        public string $four,
        public string $five,
        public string $six,
        public string $seven,
        public string $eight,
        public string $nine,
        public string $ten,
        public int $eleven,
        public int $twelve,
        public int $thirteen,
        public int $fourteen,
        public int $fifteen,
        public int $sixteen,
        public int $seventeen,
        public int $eighteen,
        public int $nineteen,
        public int $twenty,
        public bool $twentyOne,
        public bool $twentyTwo,
        public bool $twentyThree,
        public bool $twentyFour,
        public bool $twentyFive,
        public ?string $twentySix,
        public ?string $twentySeven,
        public ?string $twentyEight,
        public ?string $twentyNine,
        public ?string $thirty,
    ) {
    }
}
